<?php
/**
 * ESPACE UTILISATEUR — Support (conversation en direct avec l'équipe).
 *
 * Contrôleur : App\Http\Controllers\User\SupportController@index
 * Variables  : menu (voir resources/views/user/partials/sidebar.php) + $messages (id, sender, message, created_at, attachments[]),
 *              $supportAdminName / Email / Avatar / Initials, $attachmentRules (App\Support\Chat\SupportAttachments::clientRules()).
 * Style      : public/css/user-support.css · Comportement : public/js/user-support.js · Menu : public/css/ph-sidebar.css + ph-sidebar.js
 * Interfaces : POST /api/utilisateur/support/send (texte et/ou files[]) · GET /api/utilisateur/support/messages?after=ID
 *              GET /utilisateur/support/fichier/{message}/{n} (pièce jointe, réservée au propriétaire de la conversation)
 * Les messages sont dessinés par user-support.js à partir de window.PH_SUPPORT.messages (une seule logique d'affichage, texte comme fichiers).
 */
$__base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$__avatar = static fn ($u): string => \App\Support\Ui\UserNav::avatarUrl((string) $u, $__base);
$__userAvatar = $__avatar($user_avatar_url ?? '');
$__adminAvatar = $__avatar($supportAdminAvatar ?? '');
$__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__lastId = ! empty($messages) ? (int) end($messages)['id'] : 0;
$__faq = [
    ['Comment publier mon portfolio ?', 'Rendez-vous dans « Créer un portfolio », choisissez votre portfolio puis cliquez sur « Publier ».'],
    ['Comment changer mon abonnement ?', 'Ouvrez « Abonnement actuel » dans le menu pour voir les offres disponibles et passer à l\'offre supérieure.'],
    ['Comment modifier ma photo de profil ?', 'Allez dans « Paramètres », onglet Profil, puis envoyez votre nouvelle photo.'],
    ['Mon paiement n\'est pas confirmé, que faire ?', 'Patientez quelques minutes puis actualisez la page. Si le problème persiste, écrivez-nous ici avec la date et le montant du paiement.'],
];
$__chips = [
    ['Problème de paiement', 'Bonjour, j\'ai un problème avec un paiement : '],
    ['Publier mon portfolio', 'Bonjour, je n\'arrive pas à publier mon portfolio : '],
    ['Question sur mon abonnement', 'Bonjour, j\'ai une question sur mon abonnement : '],
    ['Signaler un problème', 'Bonjour, je souhaite signaler un problème : '],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
<title>Support — <?= $__e($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= $__base ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/user-support.css?v=<?= (int) @filemtime(public_path('css/user-support.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #F4F3FF; --bg-card: #FFFFFF;
    --text: #1a1a2c; --text-2: #4a5568; --text-3: #64708a;
    --accent: #173dff; --accent-2: #1230d6;
    --grad: #173dff;
    --grad-soft: rgba(23,61,255,.09);
    --border: rgba(23,61,255,.2); --border-card: rgba(15,23,42,.08);
    --sidebar-w: 16rem; --header-h: 4.25rem;
    --font-body: var(--ph-font, 'Inter', system-ui, sans-serif);
}
html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: inherit; color: inherit; }
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; padding-top: var(--header-h); }

/* Barre du haut */
.topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; height: var(--header-h); padding: 0 1.75rem; display: flex; align-items: center; justify-content: space-between; background: rgba(244,243,255,.94); -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(23,61,255,.1); }
.topbar-title { font-size: 1.2rem; font-weight: 600; letter-spacing: -.02em; color: var(--text); line-height: 1.1; }
.topbar-breadcrumb { margin-top: .1875rem; font-size: .875rem; color: var(--text-3); }
.topbar-right { display: flex; align-items: center; gap: .5rem; }
.topbar-btn { position: relative; width: 2.5rem; height: 2.5rem; border-radius: .75rem; background: var(--bg-card); border: 1px solid rgba(23,61,255,.14); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: background .15s, color .15s; }
.topbar-btn:hover { background: var(--grad-soft); color:var(--accent-texte, var(--accent)); }
.topbar-btn svg { width: 1.125rem; height: 1.125rem; }
.notif-badge { position: absolute; top: -.375rem; right: -.375rem; min-width: 1.125rem; height: 1.125rem; padding: 0 .25rem; display: flex; align-items: center; justify-content: center; background: #ef4444; color: #fff; font-size: .875rem; font-weight: 600; line-height: 1; border: 2px solid var(--bg); border-radius:.5rem; pointer-events: none; }
@media (max-width: 1024px) { .topbar { left: 0; padding: 0 1rem; } .main { margin-left: 0; } }
</style>
</head>
<body>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<div class="main">
    <header class="topbar">
        <div>
            <div class="topbar-title">Support</div>
            <div class="topbar-breadcrumb">Accueil &rsaquo; Support</div>
        </div>
        <div class="topbar-right">
            <a href="<?= $__base ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications" aria-label="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <span class="notif-badge" id="notifBadge"<?= ($nb_notifs_unread ?? 0) > 0 ? '' : ' style="display:none"' ?>><?= ($nb_notifs_unread ?? 0) > 99 ? '99+' : (int) ($nb_notifs_unread ?? 0) ?></span>
            </a>
        </div>
    </header>

    <div class="sp-content">
        <div class="sp-grid">

            <!-- ═══════════ CONVERSATION ═══════════ -->
            <section class="sp-chat" aria-label="Conversation avec le support">
                <div class="sp-head">
                    <div class="sp-agent-av">
                        <?php if ($__adminAvatar !== ''): ?>
                            <img src="<?= $__e($__adminAvatar) ?>" alt="">
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-6a9 9 0 0118 0v6"/><path d="M21 19a2 2 0 01-2 2h-1a2 2 0 01-2-2v-3a2 2 0 012-2h3zM3 19a2 2 0 002 2h1a2 2 0 002-2v-3a2 2 0 00-2-2H3z"/></svg>
                        <?php endif; ?>
                    </div>
                    <div class="sp-head-tx">
                        <div class="sp-head-name"><?= $__e($supportAdminName ?? 'Support') ?></div>
                        <div class="sp-head-sub"><span>Nous vous répondons ici</span></div>
                    </div>
                    <?php if (! empty($supportAdminEmail)): ?>
                    <a class="sp-head-btn" href="mailto:<?= $__e($supportAdminEmail) ?>" title="Écrire par e-mail : <?= $__e($supportAdminEmail) ?>" aria-label="Écrire par e-mail">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 6L2 7"/></svg>
                    </a>
                    <?php endif; ?>
                    <button type="button" class="sp-head-btn sp-help-btn" onclick="openMobileFaq()" title="Aide et informations" aria-label="Aide et informations">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3M12 17h.01"/></svg>
                    </button>
                </div>

                <div class="sp-stage">
                    <div class="sp-msgs" id="chatMessages" role="log" aria-live="polite" aria-label="Messages">
                        <div class="sp-empty" id="chatEmpty"<?= empty($messages) ? '' : ' style="display:none"' ?>>
                            <div class="sp-empty-ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></div>
                            <h3>Comment pouvons-nous vous aider ?</h3>
                            <p>Un problème sur la plateforme, une question ou une remarque ? Écrivez-nous : l'équipe <?= $__e($dynamicAppName ?? APP_NAME) ?> vous répond dans les plus brefs délais.</p>
                            <div class="sp-chips">
                                <?php foreach ($__chips as [$__label, $__text]): ?>
                                <button type="button" class="sp-chip" data-sp-prefill="<?= $__e($__text) ?>"><?= $__e($__label) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="sp-down" id="spDown" aria-label="Aller au dernier message">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg><i hidden>0</i>
                    </button>

                    <!-- Affiché pendant qu'on glisse des fichiers au-dessus de la conversation (ordinateur) -->
                    <div class="sp-drop" id="spDrop" hidden aria-hidden="true">
                        <div class="sp-drop-in">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/></svg>
                            <b>Déposez vos fichiers ici</b>
                            <span>Images, PDF, Word, Excel… · 10 Mo maximum par fichier</span>
                        </div>
                    </div>
                </div>

                <div class="sp-flash" id="spFlash" role="alert">
                    <svg viewBox="0 0 24 24" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg><span id="spFlashText"></span>
                </div>

                <!-- Zone de saisie (même logique que Messenger) : [+ fichier] [photo]  ( message … 😊 )  [👍 ⇄ envoyer] -->
                <form class="sp-composer" id="spComposer" autocomplete="off" novalidate onsubmit="return false">
                    <div class="sp-tray" id="spTray" hidden aria-label="Fichiers à envoyer"></div>
                    <div class="sp-bar">
                        <div class="sp-tools">
                            <button type="button" class="sp-tool" id="spAttach" title="Joindre un fichier" aria-label="Joindre un fichier">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg>
                            </button>
                            <button type="button" class="sp-tool" id="spPhoto" title="Envoyer une photo" aria-label="Envoyer une photo">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.6"/><path d="M21 15l-5-5L5 21"/></svg>
                            </button>
                        </div>
                        <div class="sp-pill">
                            <textarea id="messageInput" rows="1" maxlength="2000" placeholder="Écrivez votre message…" aria-label="Votre message"></textarea>
                            <button type="button" class="sp-emoji-btn" id="spEmojiBtn" title="Emoji" aria-label="Choisir un emoji" aria-haspopup="dialog" aria-expanded="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01M15 9h.01"/></svg>
                            </button>
                        </div>
                        <button type="button" class="sp-send" id="sendBtn" data-mode="like" aria-label="Envoyer un pouce levé">
                            <svg class="ic-like" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 21h4V9H2v12zm20-11a2 2 0 00-2-2h-6.3l.95-4.57.03-.32a1.5 1.5 0 00-.44-1.06L13.17 1 6.59 7.59A2 2 0 006 9v10a2 2 0 002 2h9a2 2 0 001.84-1.22l3.02-7.05A2 2 0 0022 12v-2z"/></svg>
                            <svg class="ic-send" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.4 20.4l17.45-7.48a1 1 0 000-1.84L3.4 3.6a.99.99 0 00-1.39.91L2 9.12c0 .5.37.93.87.99L17 12 2.87 13.88c-.5.07-.87.5-.87 1l.01 4.61c0 .71.73 1.2 1.39.91z"/></svg>
                        </button>
                    </div>
                    <div class="sp-count" id="spCount" aria-live="off"></div>

                    <div class="sp-emoji" id="spEmoji" role="dialog" aria-label="Emoji" hidden></div>
                    <input type="file" id="spFileAny" multiple hidden accept="<?= $__e(($attachmentRules ?? \App\Support\Chat\SupportAttachments::clientRules())['accept']) ?>" tabindex="-1">
                    <input type="file" id="spFileImg" multiple hidden accept="image/jpeg,image/png,image/gif,image/webp" tabindex="-1">
                </form>
            </section>

            <!-- ═══════════ AIDE (colonne à droite sur ordinateur, panneau plein écran sur téléphone) ═══════════ -->
            <aside class="sp-aside" id="spAside" aria-label="Aide et informations">
                <div class="sp-aside-head">
                    <button type="button" class="sp-head-btn" onclick="closeMobileFaq()" aria-label="Retour à la conversation">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                    </button>
                    <h2>Aide et informations</h2>
                </div>

                <div class="sp-card">
                    <div class="sp-card-title">
                        <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>Votre compte
                    </div>
                    <div class="sp-me">
                        <span class="sp-me-av"><?= $__userAvatar !== '' ? '<img src="'.$__e($__userAvatar).'" alt="">' : $__e($user_initials ?? '') ?></span>
                        <div class="sp-me-tx"><b><?= $__e($user_name ?? '') ?></b><span><?= $__e($user_email ?? '') ?></span></div>
                    </div>
                    <div class="sp-plan"><span>Plan actuel : <b><?= $__e($user_plan_name ?? \App\Services\Billing\PlanService::nomDefaut()) ?></b></span><a href="<?= $__base ?>/utilisateur/abonnement">Gérer</a></div>
                </div>

                <div class="sp-card sp-faq">
                    <div class="sp-card-title">
                        <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3M12 17h.01"/></svg>Questions fréquentes
                    </div>
                    <?php foreach ($__faq as [$__q, $__a]): ?>
                    <details><summary><?= $__e($__q) ?></summary><p><?= $__e($__a) ?></p></details>
                    <?php endforeach; ?>
                </div>

                <div class="sp-card">
                    <div class="sp-card-title">
                        <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6M10 22h4M12 2a7 7 0 00-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0012 2z"/></svg>Pour une réponse plus rapide
                    </div>
                    <ul class="sp-tips">
                        <li>Décrivez ce que vous essayez de faire et ce qui se passe.</li>
                        <li>Indiquez la page concernée et le message d'erreur affiché.</li>
                        <li>Pour un paiement : précisez la date et le montant.</li>
                    </ul>
                </div>
            </aside>

        </div>
    </div>
</div>

<script>
window.PH_SUPPORT = <?= json_encode([
    'base' => $__base,
    'lastId' => $__lastId,
    'now' => time(),
    'messages' => array_map(static fn ($m) => [
        'id' => (int) $m['id'], 'sender' => (string) $m['sender'], 'message' => (string) $m['message'],
        'created_at' => (string) $m['created_at'], 'attachments' => $m['attachments'] ?? [],
    ], $messages ?? []),
    'files' => $attachmentRules ?? \App\Support\Chat\SupportAttachments::clientRules(),
    'user' => ['avatar' => $__userAvatar, 'initials' => (string) ($user_initials ?? ''), 'prenom' => (string) ($user_prenom ?? '')],
    'admin' => ['name' => (string) ($supportAdminName ?? 'Support'), 'email' => (string) ($supportAdminEmail ?? ''), 'avatar' => $__adminAvatar, 'initials' => (string) ($supportAdminInitials ?? '')],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= $__base ?>/js/user-support.js?v=<?= (int) @filemtime(public_path('js/user-support.js')) ?>"></script>

<script>
// Pastilles en direct (cloche + « Support » du menu) : le composant du menu recopie #supportBadgeSidebar vers la version mobile.
(function () {
    function refreshBadges() {
        fetch('<?= $__base ?>/api/utilisateur/notifications/count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var total = d.count || 0, badge = document.getElementById('notifBadge');
                if (badge) { badge.textContent = total > 99 ? '99+' : total; badge.style.display = total > 0 ? 'flex' : 'none'; }
                var s = document.getElementById('supportBadgeSidebar'), n = d.support || 0;
                if (s) { s.textContent = n > 9 ? '9+' : n; s.style.display = n > 0 ? 'flex' : 'none'; }
            }).catch(function () {});
    }
    setInterval(function () { if (!document.hidden) refreshBadges(); }, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshBadges(); });
})();
</script>
<form id="ph-logout-form" method="POST" action="<?= $__base ?>/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
