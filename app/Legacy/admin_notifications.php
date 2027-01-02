<?php

$pageTitle  = 'Notifications';
$activePage = 'notifications';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
if (! adminCan('support') && ! adminCan('payment-history')) { requireAdminPerm('dashboard'); }   // D-152 : chacun y voit ses sections seulement

$payments = $unreadMessages = [];
try {
    $pdo = getDB();

    // Créer la table admin_payment_notifications si elle n'existe pas
    /* DDL gere par les migrations */

    // Marquer toutes les notifications de paiement comme lues lors de la visite
    if (adminCan('payment-history')) $pdo->exec("UPDATE admin_payment_notifications SET is_read=1 WHERE is_read=0");

    // Paiements réussis récents (toutes tables) - TOUS les paiements, pas seulement les nouveaux
    $allPayments = [];

    // Table paiement (portfolio) — pas de colonne type
    try {
        $rows = $pdo->query("
            SELECT p.*, 'portfolio' as type, p.created_at, 'portfolio' as source,
                u.fullname, u.email, u.avatar_url
            FROM paiement p
            LEFT JOIN users u ON u.id=p.user_id
            WHERE p.statut = 'success'
            ORDER BY p.created_at DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['type_label'] = 'Portfolio'; $allPayments[] = $r; }
    } catch(Exception $e){ error_log('notif paiement error: '.$e->getMessage()); }

    // Table paiement_cv (CV)
    try {
        $rows = $pdo->query("
            SELECT p.*, 'paiement_cv' as type, p.created_at, 'cv' as source,
                u.fullname, u.email, u.avatar_url
            FROM paiement_cv p
            LEFT JOIN users u ON u.id=p.user_id
            WHERE p.statut='success'
            ORDER BY p.created_at DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['type_label'] = ($r['service'] ?? null) ? \App\Services\Billing\Tarifs::nom((string) $r['service']) : 'CV'; $allPayments[] = $r; }
    } catch(Exception $e){}

    // Table paiements (abonnements)
    try {
        $rows = $pdo->query("
            SELECT p.*, 'abonnement' as type, p.created_at, 'abonnement' as source, a.nom as abo_nom,
                u.fullname, u.email, u.avatar_url
            FROM paiements p
            LEFT JOIN abonnements a ON a.id=p.abonnement_id
            LEFT JOIN users u ON u.id=p.user_id
            WHERE p.statut='succes'
            ORDER BY p.created_at DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['type_label'] = trim('Abonnement ' . preg_replace('/^abonnement\s+/iu', '', (string) $r['abo_nom'])); $allPayments[] = $r; }
    } catch(Exception $e){}

    // Trier par date DESC
    usort($allPayments, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $payments = adminCan('payment-history') ? array_slice($allPayments, 0, 50) : [];   // section non cochée : rien n'est envoyé (D-108)

    foreach($payments as &$p) {
        $p['initials'] = mb_strtoupper(mb_substr($p['fullname']??$p['email']??'?',0,1));
        $diff = time() - strtotime($p['created_at']);
        if ($diff < 3600) $p['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $p['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else $p['time_ago'] = \App\Support\Heure::date('d/m/Y', strtotime($p['created_at']));
    }
    unset($p);

    // Messages support non lus (sans réponse admin)
    $unreadMessages = $pdo->query("
        SELECT sm.id, sm.user_id, sm.message, sm.created_at,
            u.fullname, u.email, u.avatar_url,
            (SELECT COUNT(*) FROM support_messages r WHERE r.user_id=sm.user_id AND r.sender='admin' AND r.created_at > sm.created_at) as has_reply
        FROM support_messages sm
        LEFT JOIN users u ON u.id=sm.user_id
        WHERE sm.sender='user' AND sm.is_read=0
        GROUP BY sm.user_id
        ORDER BY sm.created_at DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
    if (! adminCan('support')) $unreadMessages = [];
    foreach($unreadMessages as &$m) {
        // Message sans texte = pièce(s) jointe(s) seule(s) : l'aperçu affiche « Fichier : nom » au lieu d'une ligne vide.
        if (trim((string) ($m['message'] ?? '')) === '') {
            try {
                $qAtt = $pdo->prepare("SELECT attachments FROM support_messages WHERE id=?");
                $qAtt->execute([$m['id']]);
                $m['message'] = \App\Support\Chat\SupportAttachments::preview('', $qAtt->fetchColumn() ?: null) ?: 'Fichier joint';
            } catch (Exception $eAtt) { $m['message'] = 'Fichier joint'; }
        }
        $m['initials'] = mb_strtoupper(mb_substr($m['fullname']??$m['email']??'?',0,1));
        $diff = time() - strtotime($m['created_at']);
        if ($diff < 3600) $m['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $m['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else $m['time_ago'] = \App\Support\Heure::date('d/m/Y', strtotime($m['created_at']));
    }
    unset($m);

} catch(Exception $e){}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Notifications — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
.notif-section{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:1.25rem}
.ns-header{padding:.875rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.625rem;flex-wrap:wrap}
.ns-title{font-family:inherit;font-size:.875rem;font-weight:600;color:var(--text)}
.ns-count{background:var(--accent-soft);color:var(--accent-texte, var(--accent));font-size:.875rem;font-weight:600;padding:.125rem .5rem;border-radius:3.125rem}

.notif-item{display:flex;align-items:flex-start;gap:.75rem;padding:.875rem 1.25rem;border-bottom:1px solid var(--border);transition:background .15s}
.notif-item:last-child{border-bottom:none}
.notif-item:hover{background:var(--bg)}
.ni-av{width:2.5rem;height:2.5rem;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:inherit;font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.ni-av img{width:100%;height:100%;object-fit:cover}
.ni-av.green{background:var(--success)}
.ni-info{flex:1;min-width:0}
.ni-name{font-size:.875rem;font-weight:600;color:var(--text)}
.ni-detail{font-size:.875rem;color:var(--text-2);margin-top:.1875rem;line-height:1.5}
.ni-time{font-size:.875rem;color:var(--text-3);margin-top:.25rem}
.ni-amount{font-family:inherit;font-size:.875rem;font-weight:600;color:var(--text);flex-shrink:0;white-space:nowrap;line-height:1.2}
.ni-amount-devise{font-size:.875rem;font-weight:600;color:var(--text-3);margin-left:.25rem;font-family:var(--font-body)}
.ni-type{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.125rem .5rem;border-radius:.5rem;background:var(--accent-soft);color:var(--accent-texte, var(--accent));margin-top:.25rem}
.empty-notif{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}
.ni-link{display:inline-flex;align-items:center;gap:.3125rem;font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent));text-decoration:none;padding:.3125rem .625rem;border-radius:var(--radius-sm);border:1.5px solid rgba(23,61,255,.2);background:var(--accent-soft);transition:all .18s;flex-shrink:0}
.ni-link:hover{background:var(--accent);color:#fff}
.ni-link svg{width:.75rem;height:.75rem;stroke:currentColor;fill:none;stroke-width:2.5}
.tab-panel{display:none}
.tab-panel.active{display:block}
/* Page sobre (21/12/2026, D-055) : avatars neutres, étiquettes en contour, compteurs discrets */
.ni-av,.ni-av.green{background:rgba(127,127,127,.14);color:var(--text)}
.ni-type{background:transparent;border:1px solid var(--border);color:var(--text-2)}
.ns-count{background:rgba(127,127,127,.12);color:var(--text-2)}
.ntab:not(.active) .ntab-badge{background:rgba(127,127,127,.14);color:var(--text-2)}
.ni-link{border-color:var(--border);background:transparent;color:var(--text)}
.ni-link:hover{background:var(--accent);border-color:var(--accent);color:#fff}
.notif-new-badge{background:var(--success);color:#fff;font-size:.875rem;font-weight:600;padding:.125rem .5rem;border-radius:.5rem;margin-left:.375rem}

@media(max-width:600px){
    .ni-info{flex-basis:calc(100% - 3.25rem)}
    .ni-amount,.ni-link{margin-left:3.25rem}
    .ni-detail{overflow-wrap:anywhere}
    .notif-item{flex-wrap:wrap;gap:.5rem}
    .ni-amount,.ni-link{align-self:flex-start}
    .ns-header{flex-direction:column;align-items:flex-start}
}
</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-notifs.css?v=<?= (int) @filemtime(public_path('css/ph-notifs.css')) ?>">
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('<span>Notifications</span>','Administration &rsaquo; Notifications',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>

<div class="content">

    <div class="api-tabs">
        <?php $nP = adminCan('payment-history'); if ($nP): ?><button type="button" class="api-tab active" onclick="switchTab('payments', this)">Paiements</button><?php endif; ?>
        <?php if (adminCan('support')): ?><button type="button" class="api-tab<?= $nP ? '' : ' active' ?>" onclick="switchTab('support', this)">Support sans réponse</button><?php endif; ?>
    </div>

    <!-- Payments panel -->
    <div class="tab-panel<?= $nP ? ' active' : '' ?>" id="tab-payments">
        <div class="notif-section">
            <div class="ns-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2" width="18" height="18"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                <div class="ns-title">Tous les paiements réussis</div>
                <span class="ns-count"><?= count($payments) ?></span>
                <a href="<?= BASE_PATH ?>/admin/payment-history" class="nf-btn" style="margin-left:auto">Voir tout</a>
            </div>
            <?php if(empty($payments)): ?>
                <div class="empty-notif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin-bottom:.625rem;opacity:.3"><rect x="1" y="4" width="22" height="16" rx="2"/></svg>
                    <div>Aucun paiement enregistré</div>
                </div>
            <?php else: ?>
                <?php foreach($payments as $pay):
                    $objet = ($pay['service'] ?? null) ? 'le service « ' . $pay['type_label'] . ' »' : ($pay['source'] === 'abonnement' ? 'l’' . lcfirst($pay['type_label']) : 'la publication de ' . ($pay['source'] === 'cv' ? 'CV' : 'portfolio'));
                    $somme = \App\Support\Paiement\Devises::montant($pay['montant_paye'] ?? $pay['montant'], ($pay['devise_payee'] ?? '') ?: ($pay['devise'] ?? ''));
                ?>
                <div class="nf-item">
                    <?= htmlspecialchars('Vous avez reçu un nouveau paiement : ' . $somme . ' de ' . ($pay['fullname'] ?: ($pay['email'] ?: 'un client')) . ' pour ' . $objet . '.') ?>
                    <small><?= \App\Support\Heure::date('d/m/Y à H:i', strtotime($pay['created_at'])) ?></small>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Support panel -->
    <div class="tab-panel<?= ! $nP && adminCan('support') ? ' active' : '' ?>" id="tab-support">
        <div class="notif-section">
            <div class="ns-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" width="18" height="18"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                <div class="ns-title">Messages support sans réponse</div>
                <span class="ns-count"><?= count($unreadMessages) ?></span>
                <a href="<?= BASE_PATH ?>/admin/support" class="nf-btn" style="margin-left:auto">Répondre</a>
            </div>
            <?php if(empty($unreadMessages)): ?>
                <div class="empty-notif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin-bottom:.625rem;opacity:.3"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                    <div>Aucun message en attente</div>
                </div>
            <?php else: ?>
                <?php foreach($unreadMessages as $msg): ?>
                <div class="notif-item">
                    <div class="ni-av">
                        <?php if(!empty($msg['avatar_url'])): ?><img src="<?= htmlspecialchars($msg['avatar_url']) ?>" alt=""><?php else: ?><?= $msg['initials'] ?><?php endif; ?>
                    </div>
                    <div class="ni-info">
                        <div class="ni-name"><?= htmlspecialchars($msg['fullname']?:'Utilisateur') ?></div>
                        <div class="ni-detail"><?= htmlspecialchars(mb_substr($msg['message']??'',0,100)) ?><?= mb_strlen($msg['message'])>100?'…':'' ?></div>
                        <div class="ni-time"><?= $msg['time_ago'] ?></div>
                    </div>
                    <a href="<?= BASE_PATH ?>/admin/support?user_id=<?= $msg['user_id'] ?>" class="nf-btn ni-link">
                        <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Répondre
                    </a>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>

<?php adminFooterScripts(); ?>
<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.api-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
