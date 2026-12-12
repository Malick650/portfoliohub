/**
 * FENÊTRE « PARTAGER » — comportement (CV, lettres de motivation)
 * ─────────────────────────────────────────────────────────────────────────────
 * Balisage : resources/views/user/partials/share-modal.php · Styles : public/css/cv-list.css § 7 · API : User\CollaboratorController.
 *
 * Fonctions globales (appelées par le balisage et par les listes) :
 *   openCollabModal(type, id, nom)   ouvre la fenêtre pour un élément ; type = 'cv' | 'lettre' | 'portfolio'
 *   closeCollabModal()               ferme (Échap et clic sur le fond aussi)
 *   submitCollabAdd()                invite les adresses saisies avec le droit coché (lecture seule | modification)
 *   changeCollabAccess(id, select)   enregistre le droit dès que la liste déroulante change
 *   removeCollab(id)                 retire une personne (après confirmation)
 *
 * Dépendances facultatives de la page : window.showToast(message, 'success'|'error') et window.customConfirm(message, options) → Promise<bool>.
 * Sans elles : message d'erreur dans la fenêtre / confirm() du navigateur. Tout texte venant du serveur est échappé avant d'être inséré.
 * Les textes du balisage sont ceux d'un CV ; ils sont adaptés au type d'élément à chaque ouverture (tableau KINDS).
 */
(function () {
    'use strict';

    var KINDS = {
        cv: { title: 'Partager ce CV', view: 'Peut voir le CV', edit: 'Peut voir et modifier le CV', empty: "Personne n'a encore accès à ce CV." },
        lettre: { title: 'Partager cette lettre', view: 'Peut voir la lettre', edit: 'Peut voir et modifier la lettre', empty: "Personne n'a encore accès à cette lettre." },
        portfolio: { title: 'Partager ce portfolio', view: 'Peut voir le portfolio', edit: 'Peut voir et modifier le portfolio', empty: "Personne n'a encore accès à ce portfolio." }
    };

    var itemType = null, itemId = null, returnFocus = null;

    function $(id) { return document.getElementById(id); }
    function base() { var o = $('collabModalOverlay'); return (o && o.getAttribute('data-base')) || ''; }
    function kind() { return KINDS[itemType] || KINDS.cv; }
    function esc(s) {
        if (!s && s !== 0) { return ''; }
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function toast(msg, type) {
        if (typeof window.showToast === 'function') { window.showToast(msg, type); }
    }
    function post(path, body) {
        return fetch(base() + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(function (r) { return r.json(); });
    }

    window.openCollabModal = function openCollabModal(type, id, name) {
        itemType = type;
        itemId = id;
        returnFocus = document.activeElement;
        var k = kind();
        $('collabTitle').textContent = k.title;
        $('collabHintView').textContent = k.view;
        $('collabHintEdit').textContent = k.edit;
        $('collabItemName').textContent = '« ' + name + ' »';
        $('collabEmailsInput').value = '';
        $('collabErrors').innerHTML = '';
        $('collabCount').textContent = '0';
        var first = document.querySelector('input[name="collabRight"][value="view"]');
        if (first) { first.checked = true; }
        $('collabList').innerHTML = '<div class="collab-empty">Chargement…</div>';
        $('collabModalOverlay').classList.add('open');
        document.body.style.overflow = 'hidden';
        // Pas de focus automatique au toucher : il ouvrirait le clavier et cacherait la liste des personnes.
        if (!(window.matchMedia && window.matchMedia('(pointer:coarse)').matches)) { $('collabEmailsInput').focus(); }
        loadList();
    };

    window.closeCollabModal = function closeCollabModal() {
        $('collabModalOverlay').classList.remove('open');
        document.body.style.overflow = '';
        itemType = null;
        itemId = null;
        if (returnFocus && document.body.contains(returnFocus)) { try { returnFocus.focus(); } catch (e) { /* élément remplacé */ } }
        returnFocus = null;
    };

    document.addEventListener('keydown', function (e) {
        var o = $('collabModalOverlay');
        if (e.key === 'Escape' && o && o.classList.contains('open')) { window.closeCollabModal(); }
    });

    function loadList() {
        if (!itemType || !itemId) { return; }
        fetch(base() + '/api/utilisateur/collaborateurs/list?item_type=' + encodeURIComponent(itemType) + '&item_id=' + encodeURIComponent(itemId))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var listEl = $('collabList');
                if (!data.success) {
                    listEl.innerHTML = '<div class="collab-empty">' + esc(data.message || 'Erreur de chargement') + '</div>';
                    return;
                }
                var people = data.collaborateurs || [];
                $('collabCount').textContent = String(people.length);
                if (people.length === 0) {
                    listEl.innerHTML = '<div class="collab-empty">' + esc(kind().empty) + '</div>';
                    return;
                }
                listEl.innerHTML = people.map(function (c) {
                    var label = c.fullname || c.email || 'Utilisateur';
                    var initials = String(label).trim().charAt(0).toUpperCase();
                    var avatar = c.avatar_url ? '<img src="' + esc(c.avatar_url) + '" alt="">' : '<span>' + esc(initials) + '</span>';
                    return '<div class="collab-item">'
                        + '<div class="collab-av">' + avatar + '</div>'
                        + '<div class="collab-info"><div class="collab-name">' + esc(c.fullname || 'Utilisateur') + '</div><div class="collab-email">' + esc(c.email) + '</div></div>'
                        + '<select class="collab-access" aria-label="Droits de ' + esc(label) + '" onchange="changeCollabAccess(' + Number(c.id) + ', this)">'
                        + '<option value="view"' + (c.access_level === 'view' ? ' selected' : '') + '>Lecture seule</option>'
                        + '<option value="edit"' + (c.access_level === 'edit' ? ' selected' : '') + '>Modification</option></select>'
                        + '<button type="button" class="collab-remove" onclick="removeCollab(' + Number(c.id) + ')" title="Retirer l’accès" aria-label="Retirer ' + esc(label) + '">'
                        + '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>'
                        + '</button></div>';
                }).join('');
            })
            .catch(function () { $('collabList').innerHTML = '<div class="collab-empty">Erreur de connexion au serveur</div>'; });
    }

    window.submitCollabAdd = function submitCollabAdd() {
        if (!itemType || !itemId) { return; }
        var emails = $('collabEmailsInput').value.split(/[,;\s]+/).map(function (e) { return e.trim(); }).filter(Boolean);
        var errBox = $('collabErrors');
        errBox.innerHTML = '';
        if (emails.length === 0) {
            errBox.innerHTML = '<div class="collab-error-item">Entrez au moins une adresse e-mail.</div>';
            return;
        }
        var btn = $('collabAddBtn');
        btn.disabled = true;
        var right = document.querySelector('input[name="collabRight"]:checked');
        post('/api/utilisateur/collaborateurs/add', { item_type: itemType, item_id: itemId, emails: emails, access_level: right ? right.value : 'view' })
            .then(function (data) {
                btn.disabled = false;
                if (!data.success) {
                    errBox.innerHTML = '<div class="collab-error-item">' + esc(data.message || 'Erreur') + '</div>';
                    return;
                }
                if (data.errors && data.errors.length) {
                    errBox.innerHTML = data.errors.map(function (e) { return '<div class="collab-error-item">' + esc(e.email) + ' — ' + esc(e.message) + '</div>'; }).join('');
                }
                if (data.added && data.added.length) {
                    $('collabEmailsInput').value = '';
                    toast(data.added.length + ' personne(s) ajoutée(s)', 'success');
                    loadList();
                }
            })
            .catch(function () {
                btn.disabled = false;
                errBox.innerHTML = '<div class="collab-error-item">Erreur de connexion au serveur</div>';
            });
    };

    // Changement de droits : enregistré dès le choix dans la liste (pas de bouton « valider »).
    window.changeCollabAccess = function changeCollabAccess(id, select) {
        var next = select.value, before = next === 'edit' ? 'view' : 'edit';
        select.disabled = true;
        post('/api/utilisateur/collaborateurs/update', { id: id, access_level: next })
            .then(function (data) {
                select.disabled = false;
                if (data.success) { toast('Droits mis à jour', 'success'); } else { select.value = before; toast(data.message || 'Erreur', 'error'); }
            })
            .catch(function () { select.disabled = false; select.value = before; toast('Erreur de connexion au serveur', 'error'); });
    };

    window.removeCollab = function removeCollab(id) {
        var ask = typeof window.customConfirm === 'function'
            ? window.customConfirm('Retirer cette personne ?', { title: 'Confirmation', okText: 'Retirer' })
            : Promise.resolve(window.confirm('Retirer cette personne ?'));
        return ask.then(function (ok) {
            if (!ok) { return; }
            return post('/api/utilisateur/collaborateurs/remove', { id: id })
                .then(function (data) {
                    if (data.success) { toast('Personne retirée', 'success'); loadList(); } else { toast(data.message || 'Erreur', 'error'); }
                })
                .catch(function () { toast('Erreur de connexion au serveur', 'error'); });
        });
    };
})();
