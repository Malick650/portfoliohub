/* Icône de support, inchangée, et icône de l'assistant à côté (D-162) : une fenêtre en bas à droite, un onglet chacun. Sur téléphone : en plein écran, depuis « Menu » › « Poser une question ». */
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
        /* L'icône de support ouvre le support. Côté utilisateur, une deuxième icône ouvre l'assistant (D-162). */
        var aide = null;
        if (url) {
            aide = document.createElement('button');
            aide.type = 'button'; aide.className = 'ph-chat-btn ph-as-btn'; aide.title = 'Poser une question'; aide.setAttribute('aria-label', 'Poser une question à l’assistant');
            aide.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 16v5M16.5 18.5h5"/></svg>';
            aide.addEventListener('click', function () { basculer('assistant'); });
            document.body.appendChild(aide);
        }
        function basculer(vue) {
            if (!box) return ouvrir(vue);
            if (vue === (box.querySelector('.ph-as-fil') ? 'assistant' : 'support')) return fermer();
            montrer(vue);
        }
        var fil = [];   // conversation gardée tant que la page reste ouverte, jamais enregistrée
        function ouvrir(vue) {
            box = document.createElement('div');
            box.className = 'ph-chat-box';
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-label', url ? 'Aide' : 'Support');
            box.innerHTML = '<div class="ph-chat-head">' + (url ? '<div class="ph-chat-onglets" role="tablist"><button type="button" role="tab" data-v="assistant">Assistant</button><button type="button" role="tab" data-v="support">Support</button></div>' : '<b>Support</b>')
                + '<a>Ouvrir en grand</a><button type="button" class="ph-chat-x" aria-label="Fermer">&times;</button></div><div class="ph-chat-corps"></div>';
            box.querySelector('a').href = lien.href;
            box.querySelector('.ph-chat-x').addEventListener('click', fermer);
            box.querySelectorAll('[data-v]').forEach(function (o) { o.addEventListener('click', function () { montrer(o.getAttribute('data-v')); }); });
            document.body.appendChild(box);
            btn.setAttribute('aria-expanded', 'true');
            montrer(vue);
        }
        function montrer(vue) {
            var corps = box.querySelector('.ph-chat-corps');
            box.querySelectorAll('[data-v]').forEach(function (o) { o.setAttribute('aria-selected', o.getAttribute('data-v') === vue ? 'true' : 'false'); });
            box.querySelector('a').hidden = vue !== 'support';
            corps.textContent = '';
            if (vue === 'support') {
                var f = document.createElement('iframe'); f.name = 'ph-chat'; f.title = 'Discussion de support'; f.src = lien.href; corps.appendChild(f);
                if (url) afficher(0); // ouvrir la discussion marque les messages comme lus
            } else { assistant(corps); }
        }
        function el(tag, cls, txt) { var e = document.createElement(tag); e.className = cls; if (txt) e.textContent = txt; return e; }
        function assistant(corps) {
            var api = url.replace(/notifications\/count.*$/, 'assistant');
            var liste = el('div', 'ph-as-fil'), form = el('form', 'ph-as-form'), champ = el('textarea', 'ph-as-champ'), envoi = el('button', 'ph-as-envoi');
            liste.setAttribute('aria-live', 'polite');
            champ.rows = 1; champ.maxLength = 500; champ.placeholder = 'Votre question'; champ.setAttribute('aria-label', 'Votre question');
            envoi.type = 'submit'; envoi.setAttribute('aria-label', 'Envoyer');
            envoi.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
            form.appendChild(champ); form.appendChild(envoi); corps.appendChild(liste); corps.appendChild(form);
            function bulle(m) {
                var b = el('div', 'ph-as-msg' + (m.de === 'moi' ? ' moi' : ''));
                b.appendChild(el('p', '', m.texte));
                if ((m.liens && m.liens.length) || m.support) {
                    var l = el('div', 'ph-as-liens');
                    (m.liens || []).forEach(function (x) { if (!/^\/utilisateur\//.test(x[1])) return; var a = el('a', '', x[0]); a.href = url.replace(/\/api\/.*$/, '') + x[1]; l.appendChild(a); });
                    if (m.support) { var s = el('button', '', 'Écrire à l’équipe'); s.type = 'button'; s.addEventListener('click', function () { montrer('support'); }); l.appendChild(s); }
                    b.appendChild(l);
                }
                liste.appendChild(b); liste.scrollTop = liste.scrollHeight;
                return b;
            }
            bulle({ de: 'lui', texte: 'Bonjour. Posez votre question sur le site, votre CV ou votre recherche d’emploi.' });
            fil.forEach(bulle);
            if (!fil.length) {
                fetch(api + '?page=' + encodeURIComponent(location.pathname), { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); }).then(function (r) {
                        if (fil.length || !liste.isConnected || !r.propositions) return;
                        var p = el('div', 'ph-as-idees');
                        r.propositions.forEach(function (q) { var b = el('button', '', q); b.type = 'button'; b.addEventListener('click', function () { demander(q); }); p.appendChild(b); });
                        liste.appendChild(p);
                    }).catch(function () {});
            }
            var attend = false;
            function demander(q) {
                q = q.trim(); if (!q || attend) return;
                attend = true; envoi.disabled = true; champ.value = ''; champ.style.height = '';
                var idees = liste.querySelector('.ph-as-idees'); if (idees) idees.remove();
                var avant = fil.slice(-6).map(function (m) { return { de: m.de, texte: m.texte }; });
                fil.push({ de: 'moi', texte: q }); bulle(fil[fil.length - 1]);
                var points = el('div', 'ph-as-msg ph-as-attente'); points.setAttribute('role', 'status'); points.appendChild(el('p', '', 'Je cherche la réponse…')); liste.appendChild(points); liste.scrollTop = liste.scrollHeight;
                var jeton = document.querySelector('meta[name="csrf-token"]');
                fetch(api, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': jeton ? jeton.content : '' },
                    body: JSON.stringify({ question: q, avant: avant, page: location.pathname }) })
                    .then(function (r) { if (r.status === 429) return { texte: 'Trop de questions d’un coup. Patientez une minute.' }; if (!r.ok) throw 0; return r.json(); })
                    .then(function (r) { return { de: 'lui', texte: r.texte, liens: r.liens, support: r.support }; })
                    .catch(function () { return { de: 'lui', texte: 'La réponse n’est pas arrivée. Vérifiez la connexion, puis réessayez.', support: true }; })
                    .then(function (m) { m.de = 'lui'; points.remove(); fil.push(m); if (liste.isConnected) bulle(m); attend = false; envoi.disabled = false; });
            }
            form.addEventListener('submit', function (e) { e.preventDefault(); demander(champ.value); });
            champ.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); demander(champ.value); } });
            champ.addEventListener('input', function () { champ.style.height = 'auto'; champ.style.height = Math.min(champ.scrollHeight, 110) + 'px'; });
            if (window.matchMedia && matchMedia('(min-width:1025px)').matches) champ.focus();
        }
        btn.addEventListener('click', function () { basculer('support'); });
        document.addEventListener('click', function (e) {
            var a = e.target.closest && e.target.closest('[data-assistant]'); if (!a || !url) return;
            var x = document.getElementById('phsSheetClose'); if (a.closest('#phsSheet') && x) x.click();
            if (!box) ouvrir('assistant'); else if (!box.querySelector('.ph-as-fil')) montrer('assistant');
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
