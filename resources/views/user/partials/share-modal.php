<?php
/**
 * FENÊTRE « PARTAGER » — partage d'un CV ou d'une lettre avec d'autres comptes (lecture seule ou modification).
 *
 * UNE seule copie pour toutes les pages : « Mes CV » (resources/views/user/cv-editor.php), « Mes lettres » (resources/views/user/lettres.php)
 * et l'éditeur de lettre. Inclusion :   <?php include resource_path('views/user/partials/share-modal.php'); ?>
 * puis, avant </body> :                 <script src=".../js/share-modal.js"></script>
 *
 * Styles : public/css/cv-list.css § 7 (classes .shr-*, .collab-*) · comportement : public/js/share-modal.js (openCollabModal(type, id, nom))
 * API : App\Http\Controllers\User\CollaboratorController (types acceptés : cv, portfolio, lettre ; seul le propriétaire gère les accès).
 * Les textes « Partager ce CV… » sont ceux d'un CV ; share-modal.js les adapte au type d'élément à l'ouverture.
 */
$__shrBase = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
?>
<!-- FENÊTRE « PARTAGER » (CV, lettre) — styles : public/css/cv-list.css § 7 ; script : public/js/share-modal.js -->
<div class="shr-ov" id="collabModalOverlay" data-base="<?= htmlspecialchars($__shrBase, ENT_QUOTES, 'UTF-8') ?>" onclick="if(event.target===this)closeCollabModal()">
    <div class="shr" role="dialog" aria-modal="true" aria-labelledby="collabTitle">
        <div class="shr-head">
            <span class="shr-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg></span>
            <div class="shr-ttl">
                <h2 id="collabTitle">Partager ce CV</h2>
                <p id="collabItemName">—</p>
            </div>
            <button type="button" class="shr-x" onclick="closeCollabModal()" aria-label="Fermer">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="shr-body">
            <label class="shr-label" for="collabEmailsInput">Inviter par e-mail</label>
            <textarea id="collabEmailsInput" rows="2" placeholder="prenom@exemple.com, autre@exemple.com" autocomplete="off" inputmode="email"></textarea>
            <div class="shr-rights" role="radiogroup" aria-label="Droits d’accès">
                <label class="shr-right"><input type="radio" name="collabRight" value="view" checked><span><b>Lecture seule</b><small id="collabHintView">Peut voir le CV</small></span></label>
                <label class="shr-right"><input type="radio" name="collabRight" value="edit"><span><b>Modification</b><small id="collabHintEdit">Peut voir et modifier le CV</small></span></label>
            </div>
            <div class="collab-errors" id="collabErrors" role="alert"></div>
            <button type="button" class="phb phb--primary phb--block shr-add" id="collabAddBtn" onclick="submitCollabAdd()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Ajouter ces personnes
            </button>
            <h3 class="shr-sub">Personnes ayant accès <span id="collabCount">0</span></h3>
            <div id="collabList"><div class="collab-empty">Chargement…</div></div>
        </div>
    </div>
</div>
