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
$sigMode = ($C['signature']['mode'] ?? 'texte') === 'aucune' ? 'aucune' : 'texte';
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
$__poste = (($C['sender']['poste_titre'] ?? '') === '1');
$__photo = (string) ($C['sender']['photo'] ?? '');
$__langCode = strtoupper((string) $L['langue']);
?>
<div class="le<?= $ro ? ' le--ro' : '' ?>" id="leRoot" data-letter-id="<?= (int) $L['id'] ?>" data-pane="form">

    <!-- ═══ Barre du haut ═══ -->
    <header class="le-top">
        <a class="le-btn le-back" href="<?= $__b ?>/utilisateur/lettres" title="Retour à mes lettres"><?= $__svg('back', 20) ?><span>Lettres</span></a>
        <div class="le-title">
            <span class="le-name" id="leName" title="<?= $__e($L['doc_name']) ?>"><?= $__e($L['doc_name']) ?></span>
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
                <button type="button" class="le-btn le-save" id="leSave" title="Enregistrer maintenant (Ctrl + S)"><?= $__svg('save', 18) ?><span>Enregistrer</span></button>
            <?php endif; ?>
            <a class="le-btn le-dl" id="lePrint" href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/print" target="_blank" rel="noopener" title="Ouvre la lettre prête à imprimer : choisissez « Enregistrer au format PDF »"><?= $__svg('download', 18) ?><span>Télécharger</span></a>
        </div>
    </header>

    <div class="le-main">
        <!-- ═══ Formulaire ═══ -->
        <div class="le-form" id="leForm" role="tabpanel" aria-label="Formulaire de la lettre">
            <div class="le-form-in">
                <?php if ($ro): ?>
                    <p class="le-note" role="note">Vous consultez cette lettre en lecture seule : le propriétaire ne vous a pas donné le droit de la modifier. Vous pouvez l'imprimer ou l'enregistrer en PDF.</p>
                <?php else: ?>
                    <div class="le-duo">
                        <button type="button" class="le-pick" id="leCvBtn" data-open="cv"<?= $cvChoices ? '' : ' data-empty="1"' ?>>
                            <?= $__svg('cv', 22) ?><span class="le-pick-t" id="leCvBtnT"><?= $__e($cvSel ? $cvSel['label'] : 'Sélectionner un CV') ?></span>
                        </button>
                        <?php $offTitle = trim((string) ($C['ctx']['offre'] ?? '')); ?>
                        <button type="button" class="le-pick" id="leOfferBtn" data-open="offer"<?= $offTitle !== '' ? ' data-set="1"' : '' ?>>
                            <?= $__svg('job', 22) ?><span class="le-pick-t" id="leOfferBtnT"><?= $__e($offTitle !== '' ? $offTitle : 'Sélectionner une offre') ?></span>
                        </button>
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
                                    <input type="hidden" data-f="sender.poste_titre" id="lf-sender-poste_titre" value="<?= $__poste ? '1' : '' ?>">
                                    <button type="button" class="le-sw" id="lePosteTitre" role="switch" aria-checked="<?= $__poste ? 'true' : 'false' ?>"<?= $__dis ?>><span class="le-sw-k" aria-hidden="true"></span><span>En faire le titre de la lettre</span></button>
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
                <section class="le-sec" data-sec="dest" aria-labelledby="leH-dest">
                    <?= $__head('dest', 'Destinataire', 'À qui s’adresse la lettre', false) ?>
                    <div class="le-sec-b" id="leB-dest" hidden>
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
                <section class="le-sec" data-sec="contenu" aria-labelledby="leH-contenu">
                    <?= $__head('contenu', 'Contenu', 'Objet, texte, formule de politesse et signature', false) ?>
                    <div class="le-sec-b" id="leB-contenu" hidden>
                        <?php if (! $ro): ?>
                            <p class="le-hint-ai" id="leHintAi"><?= $__svg('spark', 18) ?><span>Écrivez votre texte vous-même, ou laissez l'assistant proposer deux versions à partir du poste, de l'entreprise et de votre CV.</span><button type="button" class="le-x" id="leHintX" aria-label="Masquer ce conseil"><?= $__svg('x', 16) ?></button></p>
                        <?php endif; ?>
                        <div class="le-grid2">
                            <?= $__in('lieu', 'Lieu', 100, ['placeholder' => 'Cotonou']) ?>
                            <?= $__in('date', 'Date', 10, ['type' => 'date']) ?>
                            <?= $__in('objet', 'Objet', 200, ['wide' => true, 'placeholder' => 'Candidature au poste de …']) ?>
                            <?= $__in('salutation', 'Formule d\'appel', 120, ['wide' => true]) ?>
                        </div>
                        <label class="le-f" for="lf-body"><span class="le-l">Texte de la lettre</span>
                            <textarea class="le-in le-ta" id="lf-body" data-f="body" rows="12" maxlength="<?= (int) $maxBody ?>" placeholder="Pourquoi ce poste, pourquoi cette entreprise, ce que vous apportez. Laissez une ligne vide entre deux paragraphes."<?= $__ro ?>><?= $__e($__v('body')) ?></textarea>
                        </label>
                        <?php if (! $ro): ?>
                            <div class="le-fmt" role="toolbar" aria-label="Mise en forme du texte">
                                <button type="button" class="le-fmt-b" data-fmt="b" title="Gras (Ctrl + B) : sélectionnez des mots puis cliquez" aria-label="Gras"><?= $__svg('bold', 16) ?></button>
                                <button type="button" class="le-fmt-b" data-fmt="i" title="Italique (Ctrl + I) : sélectionnez des mots puis cliquez" aria-label="Italique"><?= $__svg('italic', 16) ?></button>
                                <button type="button" class="le-fmt-b" data-fmt="h" title="Titre : une ligne en gras mise en avant" aria-label="Titre"><?= $__svg('heading', 16) ?></button>
                                <button type="button" class="le-fmt-b" data-fmt="ul" title="Liste à puces : une puce par ligne" aria-label="Liste à puces"><?= $__svg('list', 16) ?></button>
                                <button type="button" class="le-fmt-b" data-fmt="ol" title="Liste numérotée : un numéro par ligne" aria-label="Liste numérotée"><?= $__svg('listnum', 16) ?></button>
                                <span class="le-fmt-t">Sélectionnez du texte (mots ou lignes), puis choisissez la mise en forme</span>
                            </div>
                        <?php endif; ?>
                        <div class="le-meta">
                            <span class="le-count" id="leBodyCount" aria-live="off"><span id="leBodyN"><?= (int) mb_strlen($__v('body')) ?></span> / <?= number_format((int) $maxBody, 0, ',', ' ') ?></span>
                            <?php if (! $ro): ?><button type="button" class="le-link" id="leUndo" hidden><?= $__svg('undo', 14) ?><span>Revenir au texte précédent</span></button><?php endif; ?>
                        </div>

                        <?php if (! $ro): ?>
                            <details class="le-ai" id="leAi"<?= $__v('body') === '' ? ' open' : '' ?>>
                                <summary class="le-ai-h"><?= $__svg('spark', 18) ?><span><b>Assistant de rédaction</b><small>Propose 2 versions du texte à partir du poste, de l'entreprise et de votre CV</small></span><?= $__svg('chev', 18) ?></summary>
                                <div class="le-ai-b">
                                    <div class="le-grid2">
                                        <?= $__in('ctx.poste', 'Poste visé', 160, ['placeholder' => 'Développeuse web']) ?>
                                        <?= $__in('ctx.entreprise', 'Entreprise', 140) ?>
                                    </div>
                                    <label class="le-f" for="lf-ctx-annonce"><span class="le-l">Annonce (facultatif)</span>
                                        <textarea class="le-in le-ta le-ta--sm" id="lf-ctx-annonce" data-f="ctx.annonce" rows="4" maxlength="<?= (int) $maxAnnonce ?>" placeholder="Collez ici le texte de l'offre : l'assistant s'en inspire. Il n'est jamais affiché dans votre lettre."><?= $__e($__v('ctx.annonce')) ?></textarea>
                                    </label>
                                    <p class="le-hint" id="leAiCv">CV utilisé : aucun. Choisissez-en un avec « Sélectionner un CV » pour une lettre qui vous ressemble.</p>
                                    <div class="le-tones" role="radiogroup" aria-label="Ton de la lettre">
                                        <?php foreach (['professionnel' => 'Professionnel', 'dynamique' => 'Dynamique', 'chaleureux' => 'Chaleureux', 'concis' => 'Concis'] as $k => $n): ?>
                                            <label class="le-tone"><input type="radio" name="leTone" value="<?= $k ?>" class="le-sr"<?= $k === 'professionnel' ? ' checked' : '' ?>><span><?= $__e($n) ?></span></label>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="le-cta" id="leAiGo"><?= $__svg('spark', 18) ?><span>Rédiger avec l'assistant</span></button>
                                    <p class="le-ai-err" id="leAiErr" role="alert" hidden></p>
                                    <div class="le-ai-out" id="leAiOut" hidden></div>
                                </div>
                            </details>
                        <?php endif; ?>

                        <div class="le-grid2">
                            <?= $__in('closing', 'Formule de politesse', 240, ['wide' => true]) ?>
                        </div>

                        <!-- Signature : aperçu + menu ⋮ (Modifier · Supprimer) -->
                        <div class="le-sigblock" id="leSigBlock" data-mode="<?= $__e($sigMode) ?>">
                            <div class="le-sig-h">
                                <span class="le-l">Signature</span>
                                <?php if (! $ro): ?><button type="button" class="le-sq" id="leSigMore" data-menu="sig" aria-haspopup="menu" aria-expanded="false" title="Plus d’actions" aria-label="Plus d’actions : signature"><?= $__svg('more', 18) ?></button><?php endif; ?>
                            </div>
                            <div class="le-sig-prev" id="leSigPrev"><span class="le-sigs" id="leSigSample"><?= $__e($__sigText !== '' ? $__sigText : 'Votre nom') ?></span></div>
                            <p class="le-sig-none" id="leSigNone"><span>Aucune signature</span><?php if (! $ro): ?><button type="button" class="le-link" id="leSigAdd"><?= $__svg('plus', 14) ?><span>Ajouter une signature</span></button><?php endif; ?></p>
                            <div class="le-sig-edit" id="leSigEdit" hidden>
                                <?= $__in('signature.text', 'Nom signé', 80, ['placeholder' => 'Par défaut : votre nom']) ?>
                                <div class="le-sigfonts" role="radiogroup" aria-label="Style de signature">
                                    <?php foreach ($signatureFonts as $k => $name): ?>
                                        <label class="le-sigf"><input type="radio" name="leSigFont" value="<?= $__e($k) ?>" class="le-sr"<?= ($C['signature']['font'] ?? 'dancing') === $k ? ' checked' : '' ?><?= $__dis ?>><span class="le-sigs" data-sigfont="<?= $__e($k) ?>" style="font-family:'<?= $__e($name) ?>',cursive"><?= $__e($__sigText !== '' ? $__sigText : 'Votre nom') ?></span></label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="le-grid2">
                            <?= $__in('pj', 'Pièce jointe annoncée', 80, ['wide' => true, 'placeholder' => 'CV']) ?>
                        </div>
                    </div>
                </section>

                <a class="le-cta le-cta--dl" id="lePrint2" href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/print" target="_blank" rel="noopener"><?= $__svg('download', 18) ?><span>Télécharger</span></a>
            </div>
        </div>

        <!-- ═══ Aperçu en direct ═══ -->
        <aside class="le-preview" id="lePreview" role="tabpanel" aria-label="Aperçu de la lettre">
            <div class="le-prev-top">
                <button type="button" class="le-btn le-prev-back" id="lePrevBack"><?= $__svg('back', 18) ?><span>Modifier</span></button>
                <span class="le-pill" id="lePill"><?= $__e($letterTemplates[$tplKey]['name']) ?></span>
                <a class="le-prev-open" id="lePrevOpen" href="<?= $__b ?>/utilisateur/lettres/<?= (int) $L['id'] ?>/preview" target="_blank" rel="noopener"><?= $__svg('ext', 14) ?><span>Ouvrir en grand</span></a>
            </div>
            <div class="le-stage" id="leStage">
                <iframe class="le-frame is-front" id="lePrevA" title="Aperçu de la lettre" srcdoc="<?= $__e($previewHtml ?? '') ?>"></iframe>
                <iframe class="le-frame" id="lePrevB" title="Aperçu de la lettre (mise à jour)" aria-hidden="true" tabindex="-1"></iframe>
                <p class="le-prev-err" id="lePrevErr" role="status" hidden>Aperçu momentanément indisponible. La lettre reste enregistrée ; réessai automatique à la prochaine modification.</p>
            </div>

            <!-- Barre flottante : modèle · police · espacement · mise en page · couleur · plein écran -->
            <div class="le-tb" id="leTb" role="toolbar" aria-label="Mise en forme de la lettre">
                <button type="button" class="le-tbb" data-pop="tpl" aria-haspopup="dialog" aria-expanded="false" title="Modèle" aria-label="Modèle"<?= $__dis ?>><?= $__svg('tpl', 20) ?><?= $__svg('chev', 14) ?></button>
                <button type="button" class="le-tbb le-tbb--aa" data-pop="font" aria-haspopup="dialog" aria-expanded="false" title="Police" aria-label="Police"<?= $__dis ?>><b>Aa</b><?= $__svg('chev', 14) ?></button>
                <button type="button" class="le-tbb" data-pop="space" aria-haspopup="dialog" aria-expanded="false" title="Hauteur de ligne et marges" aria-label="Hauteur de ligne et marges"<?= $__dis ?>><?= $__svg('lh', 20) ?><?= $__svg('chev', 14) ?></button>
                <button type="button" class="le-tbb" data-pop="layout" aria-haspopup="dialog" aria-expanded="false" title="Mise en page" aria-label="Mise en page"<?= $__dis ?>><?= $__svg('layout', 20) ?><?= $__svg('chev', 14) ?></button>
                <button type="button" class="le-tbb" data-pop="color" aria-haspopup="dialog" aria-expanded="false" title="Couleur" aria-label="Couleur"<?= $__dis ?>><?= $__svg('paint', 20) ?><span class="le-dot" id="leDot" style="--c:<?= $__e($accent) ?>"></span><?= $__svg('chev', 14) ?></button>
                <button type="button" class="le-tbb le-tbb--full" id="leFull" title="Plein écran" aria-label="Plein écran" aria-pressed="false"><?= $__svg('full', 20) ?></button>
            </div>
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
            </div>
        </div>
        <div class="le-pop le-pop--font" data-popbox="font" role="dialog" aria-label="Choisir une police" hidden>
            <div class="le-fonts" role="radiogroup" aria-label="Police">
                <?php foreach ($letterFonts as $k => $f): ?>
                    <button type="button" class="le-fontb" role="radio" data-font="<?= $__e($k) ?>" aria-checked="<?= $k === $fontKey ? 'true' : 'false' ?>" style="font-family:<?= $__e($f['stack']) ?>"><span><?= $__e($f['name']) ?></span><small>Candidature au poste de…</small></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="le-pop le-pop--space" data-popbox="space" role="dialog" aria-label="Hauteur de ligne et marges" hidden>
            <label class="le-rng"><span class="le-rng-h"><b>HAUTEUR DE LIGNE</b><output id="leLhOut"><?= $__e(number_format($lh, 2, '.', '')) ?></output></span>
                <input type="range" id="leLh" min="<?= LT::LH_MIN ?>" max="<?= LT::LH_MAX ?>" step="0.05" value="<?= $__e(number_format($lh, 2, '.', '')) ?>"></label>
            <div class="le-rng"><span class="le-rng-h"><b>MARGES DE PAGE</b></span>
                <div class="le-segs" role="radiogroup" aria-label="Marges de page">
                    <?php foreach (LT::MARGINS as $k => $n): ?><button type="button" class="le-segb" role="radio" data-margin="<?= $__e($k) ?>" aria-checked="<?= $k === $marginKey ? 'true' : 'false' ?>"><?= $__e($n) ?></button><?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="le-pop le-pop--layout" data-popbox="layout" role="dialog" aria-label="Mise en page" hidden>
            <div class="le-rng"><span class="le-rng-h"><b>ALIGNEMENT DU TEXTE</b></span>
                <div class="le-segs" role="radiogroup" aria-label="Alignement du texte">
                    <?php foreach (LT::ALIGNS as $k => $n): ?><button type="button" class="le-segb" role="radio" data-align="<?= $__e($k) ?>" aria-checked="<?= $k === $alignKey ? 'true' : 'false' ?>"><?= $__e($n) ?></button><?php endforeach; ?>
                </div>
            </div>
            <div class="le-rng"><span class="le-rng-h"><b>FORMAT DE PAGE</b></span>
                <div class="le-segs" role="radiogroup" aria-label="Format de page">
                    <?php foreach (LT::PAGES as $k => $n): ?><button type="button" class="le-segb" role="radio" data-page="<?= $__e($k) ?>" aria-checked="<?= $k === $pageKey ? 'true' : 'false' ?>"><?= $__e($n) ?></button><?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="le-pop le-pop--color" data-popbox="color" role="dialog" aria-label="Couleur de la lettre" hidden>
            <div class="le-sws" role="group" aria-label="Couleur">
                <?php foreach ($letterAccents as $hex): ?>
                    <button type="button" class="le-swc" data-accent="<?= $__e($hex) ?>" style="--c:<?= $__e($hex) ?>" aria-label="Couleur <?= $__e($hex) ?>" aria-pressed="<?= $hex === $accent ? 'true' : 'false' ?>"></button>
                <?php endforeach; ?>
                <label class="le-swc le-swc--custom" title="Autre couleur">
                    <input type="color" id="leAccentCustom" value="<?= $__e($accent) ?>" aria-label="Choisir une autre couleur">
                    <span aria-hidden="true">+</span>
                </label>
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
        <div class="le-dlg-h"><h2 id="leOvCvT">Sélectionner un CV</h2><button type="button" class="le-sq" data-close aria-label="Fermer"><?= $__svg('x', 18) ?></button></div>
        <div class="le-dlg-b">
            <?php if ($cvChoices): ?>
                <label class="le-search"><?= $__svg('search', 18) ?><input type="search" id="leCvQ" placeholder="Rechercher" autocomplete="off" maxlength="80" aria-label="Rechercher un CV"></label>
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
            <label class="le-search"><?= $__svg('search', 18) ?><input type="search" id="leOfferQ" placeholder="Titre du poste ou entreprise" autocomplete="off" maxlength="80" aria-label="Rechercher une offre"></label>
            <ul class="le-offers" id="leOfferList" aria-label="Offres d'emploi"></ul>
            <p class="le-hint" id="leOfferMsg" role="status" aria-live="polite"></p>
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
