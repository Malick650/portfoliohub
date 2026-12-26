/* Bulle de support (ordinateur uniquement) : ouvre la page Support dans une fenêtre en bas à droite. */
(function () {
    var root = document.documentElement;
    // Dans la fenêtre : la même page Support, sans menu ni barre du haut.
    if (window.name === 'ph-chat') { if (window.parent !== window) root.classList.add('ph-embed'); return; }

    document.addEventListener('DOMContentLoaded', function () {
        // Le lien du menu donne l'adresse et garantit que la personne a accès au support.
        var lien = document.querySelector('a[href$="/admin/support"], a[href$="/utilisateur/support"]');
        if (!lien || /\/support\/?$/.test(location.pathname)) return;
        // Pas de bulle sur les formulaires CV, lettre de motivation et portfolio.
        if (document.body.matches('.cv-editor-mode, .lt-editor-page, .pf-editor-mode')) return;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ph-chat-btn';
        btn.setAttribute('aria-label', 'Discussion avec le support');
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.9-.9L3 21l1.9-5.6A8.5 8.5 0 1121 11.5z"/></svg><i hidden></i>';
        document.body.appendChild(btn);
        root.classList.add('ph-has-chat');

        // Côté utilisateur, la bulle demande elle-même au serveur s'il y a un message non lu (l'administration garde son compteur).
        var url = /\/utilisateur\/support\/?$/.test(lien.href) ? lien.href.replace(/\/utilisateur\/support\/?$/, '/api/utilisateur/notifications/count?support=1') : '';
        function afficher(n) {
            var b = document.getElementById('supportBadgeSidebar');
            if (b) { b.textContent = n > 9 ? '9+' : n; b.style.display = n > 0 ? '' : 'none'; }
            pastille();
        }
        var enCours = false; // connexion lente : jamais deux vérifications en même temps
        function verifier() {
            if (!url || box || document.hidden || enCours) return; // fenêtre ouverte : la conversation est en train d'être lue
            enCours = true;
            fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (d) { if (d && d.success && !box) afficher(d.support || 0); })
                .catch(function () {})
                .then(function () { enCours = false; });
        }

        var box = null;
        function fermer() {
            if (!box) return;
            box.remove(); box = null; // la page est déchargée : aucun message n'est marqué lu fenêtre fermée
            btn.setAttribute('aria-expanded', 'false');
            btn.focus();
            verifier();
        }
        btn.addEventListener('click', function () {
            if (box) return fermer();
            box = document.createElement('div');
            box.className = 'ph-chat-box';
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-label', 'Support');
            box.innerHTML = '<div class="ph-chat-head"><b>Support</b><a>Ouvrir en grand</a><button type="button" aria-label="Fermer">&times;</button></div><iframe name="ph-chat" title="Discussion de support"></iframe>';
            box.querySelector('a').href = lien.href;
            box.querySelector('iframe').src = lien.href;
            box.querySelector('button').addEventListener('click', fermer);
            document.body.appendChild(box);
            btn.setAttribute('aria-expanded', 'true');
            if (url) afficher(0); // ouvrir la discussion marque les messages comme lus
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermer(); });

        // Pastille des messages non lus, recopiée du menu.
        var point = btn.querySelector('i');
        function pastille() {
            var b = document.querySelector('#supportBadgeSidebar, #sidebarSupportBadge');
            var n = b && b.style.display !== 'none' ? b.textContent.trim() : '';
            point.hidden = !parseInt(n, 10);
            point.textContent = point.hidden ? '' : n;
            btn.setAttribute('aria-label', 'Discussion avec le support' + (point.hidden ? '' : ', ' + n + ' non lue(s)'));
        }
        pastille(); setInterval(pastille, 1000);
        verifier(); setInterval(verifier, 2000);
        document.addEventListener('visibilitychange', verifier);
    });
})();
