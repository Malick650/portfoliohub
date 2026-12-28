<?php
/**
 * ÉDITEUR DE LETTRE DE MOTIVATION — composant (utilisé par resources/views/user/lettre-editor.php ; testé seul par tests/cv-studio/e2e/render_letter_editor.php)
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────────────────
 * Même disposition que l'éditeur de CV :
 *   • barre du haut : ← Lettres · nom de la lettre + état d'enregistrement · annuler / rétablir · langue · ⋮ · Enregistrer · Télécharger ;
 *   • colonne de gauche : « Sélectionner un CV | Sélectionner une offre », puis les rubriques repliables « Informations personnelles », « Destinataire », « Contenu » ;
 *   • colonne de droite : la feuille en direct + barre flottante (modèle · police · espacement · mise en page · couleur · plein écran) ;
 *   • téléphone : le formulaire seul, avec « Modèles » et « Voir la lettre » en bas ; « Voir la lettre » ouvre la feuille en plein écran.
 * Comportement : public/js/letter/letter-editor.js · Styles : public/css/letter-editor.css · Doc : docs/LETTRES.md
 *
 * Le DOM est la source de vérité des TEXTES : chaque champ porte `data-f="chemin.du.champ"` (ex. sender.nom) ; le script lit le formulaire pour enregistrer et
 * pour demander l'aperçu au serveur. Le modèle, la police, les couleurs, l'espacement… sont tenus par le script (état initial : window.PH_LETTER.init).
 * Les valeurs sont rendues ici, échappées, pour que la page fonctionne même avant le chargement du script.
 *
 * Variables : $letter {id, doc_name, template, langue, cv_id, content, design{accent,font,lh,margin,align,page}} · $readOnly · $letterAccess (owner|edit|view) · $previewHtml
 *             $cvChoices [{id,label,poste,photo,updated_at}] · $letterTemplates · $letterFonts · $letterAccents · $letterLangs · $signatureFonts · $maxBody · $maxAnnonce
 * Constante : BASE_PATH. Sécurité : toute valeur passe par $__e() ; la couleur est revérifiée (#rrggbb) ; les listes (modèles, polices, langues) viennent du serveur ;
 * les photos sont des chemins « uploads/… » déjà validés par LetterContent::photoPath().
 */
use App\Support\Letter\LetterTemplates as LT;

$__b = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$L = $letter;
$C = $L['content'];
$D = $L['design'];
$ro = ! empty($readOnly);
$isOwner = ($letterAccess ?? 'owner') === 'owner';
$__ro = $ro ? ' readonly' : '';
$__dis = $ro ? ' disabled' : '';
$accent = preg_match('/^#[0-9a-f]{6}$/', (string) ($D['accent'] ?? '')) === 1 ? (string) $D['accent'] : '#173dff';
$fontKey = isset($letterFonts[$D['font'] ?? '']) ? (string) $D['font'] : 'sans';
$tplKey = isset($letterTemplates[$L['template']]) ? (string) $L['template'] : LT::DEFAULT_TEMPLATE;
$lh = max(LT::LH_MIN, min(LT::LH_MAX, (float) ($D['lh'] ?? 1.5)));
$marginKey = isset(LT::MARGINS[$D['margin'] ?? '']) ? (string) $D['margin'] : 'm';
$alignKey = isset(LT::ALIGNS[$D['align'] ?? '']) ? (string) $D['align'] : 'left';
$pageKey = isset(LT::PAGES[$D['page'] ?? '']) ? (string) $D['page'] : 'a4';
$sigMode = in_array($C['signature']['mode'] ?? 'texte', ['aucune', 'image'], true) ? $C['signature']['mode'] : 'texte';
$sigImage = $sigMode === 'image' ? (string) ($C['signature']['image'] ?? '') : '';
$cvId = (int) ($L['cv_id'] ?? 0);
$cvSel = null;
foreach ((array) $cvChoices as $cv) {
    if ((int) $cv['id'] === $cvId) {
        $cvSel = $cv;
    }
}

$__i = [
    'back' => '<polyline points="15 18 9 12 15 6"/>',
    'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    'download' => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
    'save' => '<path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
    'spark' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
    'undo' => '<polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/>',
    'redo' => '<polyline points="15 14 20 9 15 4"/><path d="M4 20v-7a4 4 0 014-4h12"/>',
    'ext' => '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
    'cv' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="14" y2="17"/>',
    'job' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>',
    'chev' => '<polyline points="6 9 12 15 18 9"/>',
    'pen' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'more' => '<circle cx="12" cy="5" r="1.6" fill="currentColor"/><circle cx="12" cy="12" r="1.6" fill="currentColor"/><circle cx="12" cy="19" r="1.6" fill="currentColor"/>',
    'cloud' => '<path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/>',
    'tpl' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>',
    'lh' => '<line x1="12" y1="6" x2="21" y2="6"/><line x1="12" y1="12" x2="21" y2="12"/><line x1="12" y1="18" x2="21" y2="18"/><polyline points="7 8 4 5 1 8" transform="translate(2 0)"/><polyline points="7 16 4 19 1 16" transform="translate(2 0)"/><line x1="6" y1="5" x2="6" y2="19"/>',
    'layout' => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="3" x2="12" y2="21"/><line x1="3" y1="12" x2="21" y2="12"/>',
    'paint' => '<path d="M19 11l-8-8-8.6 8.6a2 2 0 000 2.8l5.2 5.2a2 2 0 002.8 0L19 11z"/><path d="M5 2l5 5"/><path d="M2 13h15"/><path d="M22 20a2 2 0 11-4 0c0-1.6 2-4 2-4s2 2.4 2 4z"/>',
    'full' => '<path d="M8 3H5a2 2 0 00-2 2v3"/><path d="M21 8V5a2 2 0 00-2-2h-3"/><path d="M3 16v3a2 2 0 002 2h3"/><path d="M16 21h3a2 2 0 002-2v-3"/>',
    'x' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    'bold' => '<path d="M6 4h8a4 4 0 014 4 4 4 0 01-4 4H6z"/><path d="M6 12h9a4 4 0 014 4 4 4 0 01-4 4H6z"/>',
    'italic' => '<line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/>',
    'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    'listnum' => '<line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>',
    'heading' => '<path d="M6 12h12"/><path d="M6 20V4"/><path d="M18 20V4"/>',
    'cam' => '<path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/>',
    'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>',
    'type' => '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'check' => '<polyline points="20 6 9 17 4 12"/>',
    'lang' => '<path d="M5 8l6 6"/><path d="M4 14l6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="M22 22l-5-10-5 10"/><path d="M14 18h6"/>',
];
$__svg = static fn (string $n, int $s = 18): string => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $__i[$n] . '</svg>';

/** Valeur d'un champ par chemin (« sender.nom »). */
$__v = static function (string $path) use ($C): string {
    $cur = $C;
    foreach (explode('.', $path) as $k) {
        $cur = is_array($cur) ? ($cur[$k] ?? '') : '';
    }

    return is_scalar($cur) ? (string) $cur : '';
};
/** Champ texte : <label><span>…</span><input data-f=…></label>. */
$__in = static function (string $path, string $label, int $max, array $o = []) use ($__e, $__v, $__ro): string {
    $id = 'lf-' . str_replace('.', '-', $path);
    $type = $o['type'] ?? 'text';
    $attrs = ($o['autocomplete'] ?? '') !== '' ? ' autocomplete="' . $__e($o['autocomplete']) . '"' : ' autocomplete="off"';
    $attrs .= ($o['inputmode'] ?? '') !== '' ? ' inputmode="' . $__e($o['inputmode']) . '"' : '';
    $attrs .= ($o['placeholder'] ?? '') !== '' ? ' placeholder="' . $__e($o['placeholder']) . '"' : '';

    return '<label class="le-f' . (! empty($o['wide']) ? ' le-f--wide' : '') . '" for="' . $id . '"><span class="le-l">' . $__e($label) . '</span>'
        . '<input class="le-in" id="' . $id . '" type="' . $__e($type) . '" data-f="' . $__e($path) . '" maxlength="' . $max . '" value="' . $__e($__v($path)) . '"' . $attrs . $__ro . '></label>';
};
/** Bouton ⋮ + chevron de l'en-tête d'une rubrique. */
$__head = static function (string $key, string $title, string $sub, bool $open) use ($__svg, $__e, $ro): string {
    return '<header class="le-sec-h"><div class="le-sec-t"><h2 id="leH-' . $key . '">' . $__e($title) . '</h2><p>' . $__e($sub) . '</p></div><div class="le-sec-tools">'
        . (! $ro ? '<button type="button" class="le-sq le-sec-more" data-menu="sec" data-sec="' . $key . '" aria-haspopup="menu" aria-expanded="false" title="Plus d’actions" aria-label="Plus d’actions : ' . $__e($title) . '">' . $__svg('more', 18) . '</button>' : '')
        . '<button type="button" class="le-sq le-sec-tgl" data-toggle="' . $key . '" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="leB-' . $key . '" title="Replier ou déplier" aria-label="Replier ou déplier : ' . $__e($title) . '">' . $__svg('chev', 18) . '</button>'
        . '</div></header>';
};
$__sigText = $C['signature']['text'] !== '' ? $C['signature']['text'] : trim(($C['sender']['prenom'] ?? '') . ' ' . ($C['sender']['nom'] ?? ''));
$__photo = (string) ($C['sender']['photo'] ?? '');
$__langCode = strtoupper((string) $L['langue']);
?>
<div class="le<?= $ro ? ' le--ro' : '' ?>" id="leRoot" data-letter-id="<?= (int) $L['id'] ?>" data-pane="form">

    <!-- ═══ Barre du haut ═══ -->
    <header class="le-top">
        <a class="le-btn le-back" href="<?= $__b ?>/utilisateur/lettres" title="Retour à mes lettres"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg><span>Lettres</span></a>
        <div class="le-title">
            <span class="le-name" data-no-i18n id="leName" title="<?= $__e($L['doc_name']) ?>"><?= $__e($L['doc_name']) ?></span>
            <?php if ($ro): ?>
                <span class="le-status le-status--ro" id="leStatus" data-state="ro"><?= $__svg('eye', 16) ?><span class="le-status-t">Lecture seule</span></span>
            <?php else: ?>
                <span class="le-status" id="leStatus" role="status" aria-live="polite" data-state="saved" title="Enregistré"><?= $__svg('cloud', 18) ?><span class="le-status-t">Enregistré</span></span>
            <?php endif; ?>
        </div>
        <div class="le-top-r">
            <?php if (! $ro): ?>
                <div class="le-pair" role="group" aria-label="Annuler / rétablir">
                    <button type="button" class="le-btn le-ico" id="leUndoAll" disabled title="Annuler (Ctrl + Z)" aria-label="Annuler"><?= $__svg('undo', 18) ?></button>
                    <button type="button" class="le-btn le-ico" id="leRedoAll" disabled title="Rétablir (Ctrl + Maj + Z)" aria-label="Rétablir"><?= $__svg('redo', 18) ?></button>
                </div>
                <div class="le-menu-wrap">
                    <button type="button" class="le-btn le-lang" id="leLangBtn" data-menu="lang" aria-haspopup="menu" aria-expanded="false" title="Langue de la lettre" aria-label="Langue de la lettre"><?= $__svg('lang', 18) ?><b id="leLangCode"><?= $__e($__langCode) ?></b><?= $__svg('chev', 14) ?></button>
                </div>
            <?php endif; ?>
            <button type="button" class="le-btn le-ico" id="leMore" data-menu="top" aria-haspopup="menu" aria-expanded="false" title="Plus d’actions" aria-label="Plus d’actions"><?= $__svg('more', 18) ?></button>
            <?php if (! $ro): ?>
            <?php endif; ?>
            <a class="le-btn le-dl" id="lePrint" href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/print" title="Ouvre la lettre prête à imprimer : choisissez « Enregistrer au format PDF »"><?= $__svg('download', 18) ?><span>Télécharger</span></a>
        </div>
    </header>

    <div class="le-main">
        <!-- ═══ Formulaire ═══ -->
        <div class="le-form" id="leForm" role="tabpanel" aria-label="Formulaire de la lettre">
            <div class="le-form-in">
                <?php if (! empty($brouillon)) { $bpType = 'lettre'; include resource_path('views/user/partials/brouillon-prive.php'); } ?>
                <?php if ($ro): ?>
                    <p class="le-note" role="note">Vous consultez cette lettre en lecture seule : le propriétaire ne vous a pas donné le droit de la modifier. Vous pouvez l'imprimer ou l'enregistrer en PDF.</p>
                <?php else: ?>
                    <div class="le-duo">
                        <span class="le-pickw"><button type="button" class="le-pick" id="leCvBtn" data-open="cv"<?= $cvChoices ? '' : ' data-empty="1"' ?>>
                            <?= $__svg('cv', 22) ?><span class="le-pick-t" id="leCvBtnT"><?= $__e($cvSel ? $cvSel['label'] : ($__v('ctx.cv_name') !== '' ? 'CV importé : ' . $__v('ctx.cv_name') : 'Importer mes informations')) ?></span>
                        </button><button type="button" class="le-pick-x" id="leCvX" title="Ne plus utiliser ce CV" aria-label="Retirer le CV choisi"<?= $cvSel || $__v('ctx.cv_name') !== '' ? '' : ' hidden' ?>><?= $__svg('x', 16) ?></button></span>
                        <?php $offTitle = trim((string) ($C['ctx']['offre'] ?? '')); ?>
                        <span class="le-pickw"><button type="button" class="le-pick" id="leOfferBtn" data-open="offer"<?= $offTitle !== '' ? ' data-set="1"' : '' ?>>
                            <?= $__svg('job', 22) ?><span class="le-pick-t" id="leOfferBtnT"><?= $__e($offTitle !== '' ? $offTitle : 'Sélectionner une offre') ?></span>
                        </button><button type="button" class="le-pick-x" id="leOfferX" title="Ne plus utiliser cette offre" aria-label="Retirer l'offre choisie"<?= $offTitle !== '' ? '' : ' hidden' ?>><?= $__svg('x', 16) ?></button></span>
                        <input type="hidden" id="lf-ctx-offre" data-f="ctx.offre" value="<?= $__e($offTitle) ?>">
                    </div>
                <?php endif; ?>

                <!-- — Informations personnelles — -->
                <section class="le-sec is-open" data-sec="perso" aria-labelledby="leH-perso">
                    <?= $__head('perso', 'Informations personnelles', 'Vos coordonnées, en haut de la lettre', true) ?>
                    <div class="le-sec-b" id="leB-perso">
                        <div class="le-perso">
                            <div class="le-photo-f">
                                <span class="le-l">Photo</span>
                                <div class="le-photo" id="lePhoto" data-has="<?= $__photo !== '' ? '1' : '0' ?>">
                                    <?php if ($__photo !== ''): ?><img src="<?= $__e($__b . '/' . $__photo) ?>" alt="Photo de la lettre" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
                                    <button type="button" class="le-photo-add" id="lePhotoAdd" title="Ajouter une photo" aria-label="Ajouter une photo"<?= $ro ? ' disabled' : '' ?>><?= $__svg('cam', 28) ?></button>
                                    <?php if (! $ro): ?><button type="button" class="le-photo-del" id="lePhotoDel" title="Retirer la photo" aria-label="Retirer la photo"<?= $__photo === '' ? ' hidden' : '' ?>><?= $__svg('x', 14) ?></button><?php endif; ?>
                                </div>
                                <input type="hidden" data-f="sender.photo" id="lf-sender-photo" value="<?= $__e($__photo) ?>">
                                <?php if (! $ro): ?><input type="file" id="lePhotoFile" accept="image/jpeg,image/png,image/webp,image/gif" hidden><?php endif; ?>
                            </div>
                            <div class="le-perso-names">
                                <?= $__in('sender.prenom', 'Prénom', 80, ['autocomplete' => 'given-name']) ?>
                                <?= $__in('sender.nom', 'Nom de famille', 80, ['autocomplete' => 'family-name']) ?>
                                <div class="le-f le-f--wide">
                                    <label class="le-l" for="lf-sender-poste">Emploi recherché</label>
                                    <input class="le-in" id="lf-sender-poste" type="text" data-f="sender.poste" maxlength="160" autocomplete="off" value="<?= $__e($__v('sender.poste')) ?>"<?= $__ro ?>>
                                    <input type="hidden" data-f="sender.poste_titre" id="lf-sender-poste_titre" value="">
                                </div>
                            </div>
                        </div>
                        <div class="le-grid2">
                            <?= $__in('sender.email', 'Adresse e-mail', 160, ['type' => 'email', 'autocomplete' => 'email', 'inputmode' => 'email']) ?>
                            <?= $__in('sender.telephone', 'Numéro de téléphone', 40, ['type' => 'tel', 'autocomplete' => 'tel', 'inputmode' => 'tel']) ?>
                            <?= $__in('sender.adresse', 'Adresse', 160, ['wide' => true, 'autocomplete' => 'street-address']) ?>
                            <?= $__in('sender.cp', 'Code postal', 20, ['autocomplete' => 'postal-code']) ?>
                            <?= $__in('sender.ville', 'Ville', 100, ['autocomplete' => 'address-level2']) ?>
                        </div>
                    </div>
                </section>

                <!-- — Destinataire — -->
                <section class="le-sec is-open" data-sec="dest" aria-labelledby="leH-dest">
                    <?= $__head('dest', 'Destinataire', 'À qui s’adresse la lettre', true) ?>
                    <div class="le-sec-b" id="leB-dest">
                        <div class="le-grid2">
                            <?= $__in('recipient.entreprise', 'Entreprise', 140, ['autocomplete' => 'organization']) ?>
                            <?= $__in('recipient.nom', 'Personne à contacter', 120, ['placeholder' => 'Mme Aïcha Dossou']) ?>
                            <?= $__in('recipient.fonction', 'Fonction', 120, ['wide' => true, 'placeholder' => 'Responsable des ressources humaines']) ?>
                            <?= $__in('recipient.adresse', 'Adresse', 160, ['wide' => true]) ?>
                            <?= $__in('recipient.cp', 'Code postal', 20) ?>
                            <?= $__in('recipient.ville', 'Ville', 100) ?>
                        </div>
                    </div>
                </section>

                <!-- — Contenu — -->
                <section class="le-sec is-open" data-sec="contenu" aria-labelledby="leH-contenu">
                    <?= $__head('contenu', 'Contenu', 'Objet, texte, formule de politesse et signature', true) ?>
                    <div class="le-sec-b" id="leB-contenu">
                        <div class="le-grid2">
                            <?= $__in('lieu', 'Lieu', 100, ['placeholder' => 'Cotonou']) ?>
                            <?= $__in('date', 'Date', 10, ['type' => 'date']) ?>
                            <?= $__in('objet', 'Objet', 200, ['wide' => true, 'placeholder' => 'Candidature au poste de …']) ?>
                            <?= $__in('salutation', 'Formule d\'appel', 120, ['wide' => true]) ?>
                        </div>
                        <!-- Texte de la lettre : même champ que le formulaire du CV — zone grise, barre d'outils dans le cadre, « Suggestions de l'IA » à droite -->
                        <div class="le-f"><label class="le-l" for="lf-body">Texte de la lettre</label>
                            <?php if (! $ro): ?><div class="le-aimhint" id="leAimHint"><?= $__svg('spark', 18) ?><span>Sélectionnez une phrase pour changer le ton, reformuler ou développer à l'aide de l'IA.</span><button type="button" class="le-aimhint-x" id="leAimHintX" aria-label="Masquer ce conseil"><?= $__svg('x', 16) ?></button></div><?php endif; ?>
                            <div class="le-rte" id="leRte">
                                <textarea class="le-rte-ta" id="lf-body" data-f="body" rows="12" maxlength="<?= (int) $maxBody ?>" placeholder="Pourquoi ce poste, pourquoi cette entreprise, ce que vous apportez. Laissez une ligne vide entre deux paragraphes."<?= $__ro ?>><?= $__e($__v('body')) ?></textarea>
                                <?php if (! $ro): ?>
                                    <div class="le-fmt" role="toolbar" aria-label="Mise en forme du texte">
                                        <button type="button" class="le-fmt-b" data-fmt="b" title="Gras (Ctrl + B) : sélectionnez des mots puis cliquez" aria-label="Gras"><?= $__svg('bold', 16) ?></button>
                                        <button type="button" class="le-fmt-b" data-fmt="i" title="Italique (Ctrl + I) : sélectionnez des mots puis cliquez" aria-label="Italique"><?= $__svg('italic', 16) ?></button>
                                        <button type="button" class="le-fmt-b" data-fmt="h" title="Titre : une ligne en gras mise en avant" aria-label="Titre"><?= $__svg('heading', 16) ?></button>
                                        <span class="le-fmt-sep" aria-hidden="true"></span>
                                        <button type="button" class="le-fmt-b" data-fmt="ul" title="Liste à puces : une puce par ligne" aria-label="Liste à puces"><?= $__svg('list', 16) ?></button>
                                        <button type="button" class="le-fmt-b" data-fmt="ol" title="Liste numérotée : un numéro par ligne" aria-label="Liste numérotée"><?= $__svg('listnum', 16) ?></button>
                                        <span class="le-rte-extra">
                                            <span class="le-aigroup" id="leAiGroup">
                                                <button type="button" class="le-ai-act" id="leAiBtn" title="Proposer un texte à partir de l'offre et du CV choisis en haut"><?= $__svg('spark', 16) ?><span>Suggestions de l'IA</span></button>
                                                <button type="button" class="le-ai-act le-ai-sec" id="leAiAgain" title="Nouvelles suggestions" aria-label="Nouvelles suggestions"><?= $__svg('undo', 16) ?></button>
                                            </span>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="le-meta">
                            <span class="le-count" id="leBodyCount" aria-live="off"><span id="leBodyN"><?= (int) mb_strlen($__v('body')) ?></span> / <?= number_format((int) $maxBody, 0, ',', ' ') ?></span>
                            <?php if (! $ro): ?><button type="button" class="le-link" id="leUndo" hidden><?= $__svg('undo', 14) ?><span>Revenir au texte précédent</span></button><?php endif; ?>
                        </div>

                        <!-- Contexte de l'IA (rempli par « Sélectionner une offre ») : jamais affiché dans la lettre ; gardé pour l'enregistrement. -->
                        <input type="hidden" data-f="ctx.poste" id="lf-ctx-poste" value="<?= $__e($__v('ctx.poste')) ?>">
                        <input type="hidden" data-f="ctx.entreprise" id="lf-ctx-entreprise" value="<?= $__e($__v('ctx.entreprise')) ?>">
                        <input type="hidden" data-f="ctx.cv_name" id="lf-ctx-cv_name" value="<?= $__e($__v('ctx.cv_name')) ?>">
                        <textarea hidden data-f="ctx.cv_text" id="lf-ctx-cv_text"<?= $__ro ?>><?= $__e($__v('ctx.cv_text')) ?></textarea>
                        <textarea hidden data-f="ctx.annonce" id="lf-ctx-annonce" maxlength="<?= (int) $maxAnnonce ?>"<?= $__ro ?>><?= $__e($__v('ctx.annonce')) ?></textarea>

                        <!-- Signature : comme le CV — libellé + ⋮ (Modifier · Supprimer), cadre gris → fenêtre Dessiner / Taper / Importer (public/js/signature-pad.js) -->
                        <div class="le-sigblock" id="leSigBlock" data-mode="<?= $__e($sigMode) ?>">
                            <div class="le-sig-h">
                                <span class="le-l">Signature</span>
                                <?php if (! $ro): ?><button type="button" class="le-sq" id="leSigMore" data-menu="sig" aria-haspopup="menu" aria-expanded="false" title="Options de la signature" aria-label="Options de la signature"<?= $sigMode === 'aucune' ? ' hidden' : '' ?>><?= $__svg('more', 18) ?></button><?php endif; ?>
                            </div>
                            <input type="hidden" data-f="signature.image" id="lf-signature-image" value="<?= $__e($sigImage) ?>">
                            <button type="button" class="le-sigbox" id="leSigBox" aria-label="<?= $sigImage !== '' ? 'Modifier la signature' : 'Ajouter une signature' ?>"<?= $__dis ?>>
                                <?php if ($sigImage !== ''): ?><img alt="Signature" src="<?= $__e($sigImage) ?>"><?php else: ?><?= $__svg('pen', 24) ?><?php endif; ?>
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- ═══ Aperçu en direct ═══ -->
        <aside class="le-preview" id="lePreview" role="tabpanel" aria-label="Aperçu de la lettre">
            <div class="le-prev-top">
                <button type="button" class="le-btn le-prev-back" id="lePrevBack"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg><span>Retour</span></button>
                <b class="le-prev-ttl">Aperçu</b>
                <span class="le-pill" id="lePill" hidden><?= $__e($letterTemplates[$tplKey]['name']) ?></span>
                <a class="le-prev-open" id="lePrevOpen" hidden href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/preview" target="_blank" rel="noopener"><?= $__svg('ext', 14) ?><span>Ouvrir en grand</span></a>
                <a class="le-btn le-dl le-prev-dl" id="lePrint2" href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/print"><?= $__svg('download', 18) ?><span>Télécharger</span></a>
            </div>
            <div class="le-stage" id="leStage">
                <iframe class="le-frame is-front" id="lePrevA" title="Aperçu de la lettre" srcdoc="<?= $__e($previewHtml ?? '') ?>"></iframe>
                <iframe class="le-frame" id="lePrevB" title="Aperçu de la lettre (mise à jour)" aria-hidden="true" tabindex="-1"></iframe>
                <p class="le-prev-err" id="lePrevErr" role="status" hidden>Aperçu momentanément indisponible. La lettre reste enregistrée ; réessai automatique à la prochaine modification.</p>
            </div>

            <!-- Barre flottante : modèle · police · espacement · mise en page · couleur · plein écran -->
            <!-- Barre sous l'aperçu : copie de celle du CV (studio.toolbar.js → public/js/letter/letter-toolbar.js) ; seuls les modèles sont ceux des lettres -->
            <div class="cv-prev-toolbar le-cvbar" id="leTb" role="toolbar" aria-label="Mise en forme de la lettre">
                <button type="button" class="cv-pt-btn" data-pop="tpl" aria-haspopup="dialog" aria-expanded="false" title="Modèles"<?= $__dis ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg><span>Modèles</span><svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></button>
                <span class="cv-pt-spacer"></span>
                <button type="button" class="cv-pt-btn" data-ltb="font" title="Police"<?= $__dis ?>><b class="cv-pt-aa">Aa</b><span id="leFontName"><?= $__e($letterFonts[$fontKey]['name'] ?? 'Police') ?></span><svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></button>
                <button type="button" class="cv-pt-btn" data-ltb="spacing" title="Espacement"<?= $__dis ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="8 7 4 11 8 15"/><path d="M4 11h4"/><line x1="12" y1="6" x2="21" y2="6"/><line x1="12" y1="12" x2="21" y2="12"/><line x1="12" y1="18" x2="21" y2="18"/></svg><span>Espacement</span><svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></button>
                <button type="button" class="cv-pt-btn" data-ltb="layout" title="Mise en page"<?= $__dis ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="3" x2="12" y2="21"/><line x1="3" y1="12" x2="12" y2="12"/></svg><span>Mise en page</span><svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></button>
                <button type="button" class="cv-pt-btn" data-ltb="colors" title="Couleurs"<?= $__dis ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 11l-8-8-8.6 8.6a2 2 0 000 2.8l5.2 5.2a2 2 0 002.8 0L19 11z"/><path d="M5 2l5 5"/><path d="M21 15s2 2.2 2 3.5a2 2 0 01-4 0c0-1.3 2-3.5 2-3.5z"/></svg><span>Couleurs</span><svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></button>
                <span class="cv-pt-spacer"></span>
                <button type="button" class="cv-pt-btn cv-pt-full" id="leFull" title="Plein écran de l'aperçu" aria-label="Plein écran" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg></button>
            </div>
            <?php
            $__tbBg = [];
            foreach (\App\Support\Cv\CvStudioConfig::backgrounds() as $__id => $__bgd) { $__tbBg[] = ['id' => $__id, 'label' => $__bgd['label'], 'thumb' => 'data:image/svg+xml,' . rawurlencode(\App\Support\Cv\CvBackgrounds::svg($__id, '#475569') ?? '')]; }
            $__tbFonts = [];
            foreach ($letterFonts as $__k => $__f) { $__tbFonts[] = ['key' => $__k, 'label' => $__f['name'], 'stack' => $__f['stack'], 'google' => $__f['google'] ?? null]; }
            $__tbCfg = ['fonts' => $__tbFonts, 'fontSizes' => array_keys(\App\Support\Cv\CvStudioConfig::fontSizes()), 'spacing' => ['paragraph' => array_keys(\App\Support\Cv\CvStudioConfig::spacing()['paragraph']), 'section' => array_keys(\App\Support\Cv\CvStudioConfig::spacing()['section']), 'margins' => array_keys(LT::MARGINS)],
                'lineHeight' => \App\Support\Cv\CvStudioConfig::lineHeight(), 'palettes' => \App\Support\Cv\CvStudioConfig::palettes(), 'backgrounds' => $__tbBg, 'aligns' => LT::ALIGNS, 'pages' => LT::PAGES];
            ?>
            <script type="application/json" id="leTbCfg"><?= json_encode($__tbCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        </aside>
    </div>

    <!-- ═══ Fenêtres de la barre flottante (une seule ouverte à la fois ; feuilles du bas sur téléphone) ═══ -->
    <div class="le-pops" id="lePops">
        <!-- — fenêtres de la barre (une seule ouverte à la fois) — -->
        <div class="le-pop le-pop--tpl" data-popbox="tpl" role="dialog" aria-label="Choisir un modèle" hidden>
            <div class="le-tpls" role="radiogroup" aria-label="Modèle de lettre">
                <?php foreach ($letterTemplates as $key => $t): ?>
                    <button type="button" class="le-tpl" role="radio" data-tpl="<?= $__e($key) ?>" aria-checked="<?= $key === $tplKey ? 'true' : 'false' ?>" title="<?= $__e($t['hint']) ?>">
                        <span class="le-th"><iframe tabindex="-1" aria-hidden="true" sandbox="allow-same-origin" title="" data-src="<?= $__e($__b . '/utilisateur/lettres/modele/' . $key) ?>"></iframe></span>
                        <b><?= $__e($t['name']) ?></b>
                    </button>
                <?php endforeach; ?>
                <?php foreach ($letterPlus ?? [] as $key => $t): ?>
                    <a class="le-tplus" href="<?= $__e($__b) ?>/utilisateur/abonnement" title="Compris dans la formule <?= $__e($t['plan_nom']) ?>">
                        <span class="le-th"><iframe tabindex="-1" aria-hidden="true" sandbox="allow-same-origin" title="" data-src="<?= $__e($__b . '/utilisateur/lettres/modele/' . $key) ?>"></iframe></span>
                        <b><?= $__e($t['name']) ?></b><small>Formule <?= $__e($t['plan_nom']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ═══ Téléphone : boutons flottants ═══ -->
    <div class="le-dock" id="leDock">
        <?php if (! $ro): ?><button type="button" class="le-dockb" id="leDockTpl"><?= $__svg('tpl', 20) ?><span>Modèles</span></button><?php endif; ?>
        <button type="button" class="le-dockb" id="leDockPrev"><?= $__svg('eye', 20) ?><span>Voir la lettre</span></button>
    </div>
</div>

<?php if (! $ro): ?>
<!-- ═══ Fenêtre « Sélectionner un CV » ═══ -->
<div class="le-ov" id="leOvCv" hidden>
    <div class="le-dlg" role="dialog" aria-modal="true" aria-labelledby="leOvCvT">
        <div class="le-dlg-h"><h2 id="leOvCvT">Importer mes informations</h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b">
            <div class="ph-fix">
            <div class="le-cvtabs" role="tablist" aria-label="Origine du CV">
                <?php if ($cvChoices): ?><button type="button" class="le-cvtab is-on" role="tab" aria-selected="true" data-cvtab="mine">Mes CV sur la plateforme</button><?php endif; ?>
                <button type="button" class="le-cvtab<?= $cvChoices ? '' : ' is-on' ?>" role="tab" aria-selected="<?= $cvChoices ? 'false' : 'true' ?>" data-cvtab="import">Importer un fichier</button>
                <button type="button" class="le-cvtab" role="tab" aria-selected="false" data-cvtab="photo">Prendre en photo</button>
            </div>
            <?php if ($cvChoices): ?><label class="le-search" data-cvsearch><?= $__svg('search', 18) ?><input type="search" id="leCvQ" placeholder="Rechercher" autocomplete="off" maxlength="80" aria-label="Rechercher un CV"></label><?php endif; ?>
            </div>
            <div data-cvpane="mine"<?= $cvChoices ? '' : ' hidden' ?>>
            <?php if ($cvChoices): ?>
                
                <ul class="le-cvs" id="leCvList">
                    <?php foreach ($cvChoices as $cv): ?>
                        <li><button type="button" class="le-cvc" data-cv="<?= (int) $cv['id'] ?>" data-q="<?= $__e(mb_strtolower($cv['label'] . ' ' . $cv['poste'])) ?>" aria-pressed="<?= (int) $cv['id'] === $cvId ? 'true' : 'false' ?>">
                            <span class="le-cvc-i"><?php if ($cv['photo'] !== ''): ?><img src="<?= $__e($__b . '/' . $cv['photo']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><?= $__svg('cv', 26) ?><?php endif; ?></span>
                            <span class="le-cvc-t"><b><?= $__e($cv['label']) ?></b><small><?= $__e($cv['poste'] !== '' ? $cv['poste'] : 'Sans poste indiqué') ?></small></span>
                        </button></li>
                    <?php endforeach; ?>
                </ul>
                <p class="le-empty" id="leCvNone" hidden>Aucun CV ne correspond.</p>
                <p class="le-hint">Vos coordonnées, l'emploi recherché et la photo sont repris du CV choisi (vous pouvez aussi ajouter votre propre photo). Ce CV sert aussi à l'assistant de rédaction.</p>
            <?php else: ?>
                <p class="le-empty">Vous n'avez pas encore de CV. Créez-en un : ses informations pourront ensuite être reprises dans vos lettres.</p>
            <?php endif; ?>
            </div>
            <!-- Onglet « Importer un CV » : PDF, Word, texte ou photo ; le fichier est lu puis oublié, seul son texte est gardé pour l'IA -->
            <div data-cvpane="import"<?= $cvChoices ? ' hidden' : '' ?>>
                <input type="file" id="leCvFile" accept=".pdf,.docx,.txt,.jpg,.jpeg,.png,.webp" hidden>
                <div class="le-cvdrop" id="leCvDrop" tabindex="0" role="button" aria-label="Importer un CV (PDF, Word, texte ou photo)">
                    <?= $__svg('cv', 32) ?>
                    <p>Faites glisser votre CV ici ou cliquez pour le choisir.</p>
                    <small>PDF, Word (.docx), texte ou photo : 10 Mo au plus</small>
                </div>
                <p class="le-cvimp" id="leCvImp" hidden><?= $__svg('cv', 18) ?><span id="leCvImpName"></span><button type="button" class="le-link" id="leCvImpDel">Retirer</button></p>
                <p class="le-hint">Le fichier n'est pas conservé : seul son texte est gardé pour que l'IA écrive une lettre qui vous ressemble.</p>
            </div>
            <!-- Onglet « Prendre en photo » : photos d'un CV papier (appareil photo du téléphone) lues par l'IA ; les images ne sont pas conservées -->
            <div data-cvpane="photo" hidden>
                <input type="file" id="leCvCam" accept="image/*" capture="environment" multiple hidden>
                <div class="le-cvdrop" id="leCvCamBtn" tabindex="0" role="button" aria-label="Prendre en photo un CV papier">
                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <p>Prenez votre CV papier en photo (une photo par page) ou choisissez des images.</p>
                    <small>JPEG, PNG ou WebP — 4 pages au plus</small>
                </div>
                <p class="le-hint" id="leCvCamMsg" role="status" aria-live="polite">Les photos ne sont pas conservées : l'IA en lit le texte pour écrire votre lettre.</p>
            </div>
            <p class="le-err" id="leCvErr" role="alert" hidden></p>
        </div>
        <div class="le-dlg-f">
            <?php if ($cvId > 0): ?><button type="button" class="le-btn" id="leCvNoneBtn">Ne plus utiliser de CV</button><?php endif; ?>
            <a class="le-btn le-btn--blue" href="<?= $__b ?>/utilisateur/cv"><?= $__svg('plus', 16) ?><span>Créer un nouveau CV</span></a>
        </div>
    </div>
</div>

<!-- ═══ Fenêtre « Sélectionner une offre » ═══ -->
<div class="le-ov" id="leOvOffer" hidden>
    <div class="le-dlg" role="dialog" aria-modal="true" aria-labelledby="leOvOfferT">
        <div class="le-dlg-h"><h2 id="leOvOfferT">Sélectionner une offre</h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b">
            <div class="ph-fix">
            <div class="le-cvtabs" role="tablist" aria-label="Origine de l'offre">
                <button type="button" class="le-offtab is-on" role="tab" aria-selected="true" data-offtab="enregistrees">Offres enregistrées</button>
                <button type="button" class="le-offtab" role="tab" aria-selected="false" data-offtab="autres">Autres offres</button>
                <button type="button" class="le-offtab" role="tab" aria-selected="false" data-offtab="import">Importer une offre</button>
            </div>
            <label class="le-search" data-offsearch><?= $__svg('search', 18) ?><input type="search" id="leOfferQ" placeholder="Poste ou entreprise…" autocomplete="off" maxlength="80" aria-label="Rechercher une offre"></label>
            </div>
            <div data-offpane="browse">
                
                <p class="le-hint" id="leOfferMsg" role="status" aria-live="polite"></p>
                <ul class="le-offers" id="leOfferList" aria-label="Offres d'emploi"></ul>
            </div>
            <div data-offpane="import" hidden>
                <input type="file" id="leOfferFile" accept=".pdf,.docx,.txt,.jpg,.jpeg,.png,.webp" hidden>
                <input type="file" id="leOfferCam" accept="image/*" capture="environment" hidden>
                <button type="button" class="le-offpick" id="leOfferFileBtn"><?= $__svg('download', 18) ?><span>Importer un fichier ou une photo</span></button>
                <button type="button" class="le-offpick le-offpick--cam" id="leOfferCamBtn"><?= $__svg('cam', 18) ?><span>Prendre une photo</span></button>
                <p class="le-hint" id="leOfferImpMsg" role="status">PDF, Word, texte ou photo (10 Mo au plus). Vérifiez le texte lu avant de continuer.</p>
                <input class="le-in" type="text" id="leOfferTitle" maxlength="120" placeholder="Intitulé du poste (facultatif)" aria-label="Intitulé du poste" data-champ-fixe>
                <textarea class="le-in le-ta" id="leOfferText" rows="7" maxlength="<?= (int) $maxAnnonce ?>" placeholder="Collez ici le texte de l’offre : poste, missions, profil recherché…" aria-label="Texte de l’offre" data-champ-fixe></textarea>
                <button type="button" class="le-btn le-btn--blue" id="leOfferUse" disabled>Utiliser cette offre</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══ Fenêtre « Renommer » ═══ -->
<div class="le-ov" id="leOvName" hidden>
    <form class="le-dlg le-dlg--sm" role="dialog" aria-modal="true" aria-labelledby="leOvNameT" novalidate>
        <div class="le-dlg-h"><h2 id="leOvNameT">Renommer la lettre</h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b">
            <p class="le-hint">Ce nom n’apparaît que dans votre liste de lettres. Laissez vide pour reprendre le nom automatique.</p>
            <input class="le-in" id="leNameIn" type="text" maxlength="120" autocomplete="off" aria-label="Nom de la lettre">
            <p class="le-err" id="leNameErr" role="alert" hidden></p>
        </div>
        <div class="le-dlg-f"><button type="button" class="le-btn" data-close>Annuler</button><button type="submit" class="le-btn le-btn--blue" id="leNameOk">Enregistrer</button></div>
    </form>
</div>
<!-- Traduction du texte, proposée au changement de langue (comme dans le CV) -->
<div class="le-ov" id="leOvTr" hidden>
    <div class="le-dlg le-dlg--sm" role="dialog" aria-modal="true" aria-labelledby="leTrT">
        <div class="le-dlg-h"><h2 id="leTrT" data-no-i18n></h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b"><p class="le-hint">L’IA peut traduire le texte que vous avez rédigé. Les noms, les coordonnées et les dates restent inchangés, et vous pourrez annuler.</p><p class="le-err" id="leTrErr" role="alert" hidden></p></div>
        <div class="le-dlg-f" style="display:flex;flex-wrap:nowrap;gap:8px"><button type="button" class="le-btn" data-close id="leTrKeep" style="flex:1;justify-content:center">Conserver mon texte</button><button type="button" class="le-btn le-btn--blue" id="leTrGo" style="flex:1;justify-content:center">Traduire avec l’IA</button></div>
    </div>
</div>
<div class="le-ov" id="leOvConfirm" hidden>
    <div class="le-dlg le-dlg--sm" role="alertdialog" aria-modal="true" aria-labelledby="leCfT" aria-describedby="leCfP">
        <div class="le-dlg-h"><h2 id="leCfT">Confirmer</h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b"><p class="le-hint" id="leCfP"></p></div>
        <div class="le-dlg-f"><button type="button" class="le-btn" data-close id="leCfNo">Annuler</button><button type="button" class="le-btn le-btn--danger" id="leCfYes">Vider</button></div>
    </div>
</div>
<?php endif; ?>

<!-- Menus ⋮ / langue : remplis par letter-editor.js -->
<div class="le-menu" id="leMenu" role="menu" hidden></div>
<div class="le-scrim" id="leScrim" hidden></div>
