<?php

$pageTitle  = 'Notifications';
$activePage = 'notifications';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('dashboard');

$payments = $unreadMessages = [];
try {
    $pdo = getDB();

    // Créer la table admin_payment_notifications si elle n'existe pas
    /* DDL gere par les migrations */

    // Marquer toutes les notifications de paiement comme lues lors de la visite
    $pdo->exec("UPDATE admin_payment_notifications SET is_read=1 WHERE is_read=0");

    // Paiements réussis récents (toutes tables) - TOUS les paiements, pas seulement les nouveaux
    $allPayments = [];

    // Table paiement (portfolio) — pas de colonne type
    try {
        $rows = $pdo->query("
            SELECT p.id, p.montant, p.statut, 'portfolio' as type, p.created_at, 'portfolio' as source,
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
            SELECT p.id, p.montant, p.statut, 'paiement_cv' as type, p.created_at, 'cv' as source,
                u.fullname, u.email, u.avatar_url
            FROM paiement_cv p
            LEFT JOIN users u ON u.id=p.user_id
            WHERE p.statut='success'
            ORDER BY p.created_at DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['type_label'] = 'CV'; $allPayments[] = $r; }
    } catch(Exception $e){}

    // Table paiements (abonnements)
    try {
        $rows = $pdo->query("
            SELECT p.id, p.montant, p.statut, 'abonnement' as type, p.created_at, 'abonnement' as source,
                u.fullname, u.email, u.avatar_url
            FROM paiements p
            LEFT JOIN users u ON u.id=p.user_id
            WHERE p.statut='succes'
            ORDER BY p.created_at DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['type_label'] = 'Abonnement'; $allPayments[] = $r; }
    } catch(Exception $e){}

    // Trier par date DESC
    usort($allPayments, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $payments = array_slice($allPayments, 0, 50);

    foreach($payments as &$p) {
        $p['initials'] = strtoupper(substr($p['fullname']??$p['email']??'?',0,1));
        $diff = time() - strtotime($p['created_at']);
        if ($diff < 3600) $p['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $p['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else $p['time_ago'] = date('d/m/Y', strtotime($p['created_at']));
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
    foreach($unreadMessages as &$m) {
        // Message sans texte = pièce(s) jointe(s) seule(s) : l'aperçu affiche « 📎 nom du fichier » au lieu d'une ligne vide.
        if (trim((string) ($m['message'] ?? '')) === '') {
            try {
                $qAtt = $pdo->prepare("SELECT attachments FROM support_messages WHERE id=?");
                $qAtt->execute([$m['id']]);
                $m['message'] = \App\Support\Chat\SupportAttachments::preview('', $qAtt->fetchColumn() ?: null) ?: '📎 Fichier';
            } catch (Exception $eAtt) { $m['message'] = '📎 Fichier'; }
        }
        $m['initials'] = strtoupper(substr($m['fullname']??$m['email']??'?',0,1));
        $diff = time() - strtotime($m['created_at']);
        if ($diff < 3600) $m['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $m['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else $m['time_ago'] = date('d/m/Y', strtotime($m['created_at']));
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
.notif-tabs{display:flex;gap:6px;margin-bottom:20px;flex-wrap:nowrap;overflow-x:auto;padding-bottom:2px}
.ntab{display:inline-flex;align-items:center;gap:7px;padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);transition:all .18s;white-space:nowrap;flex-shrink:0}
.ntab:hover{border-color:var(--accent);color:var(--accent)}
.ntab.active{background:var(--accent);color:#fff;border-color:var(--accent)}
.ntab-badge{background:rgba(255,255,255,.3);padding:1px 7px;border-radius:8px;font-size:11px;font-weight:600}
.ntab.active .ntab-badge{background:rgba(255,255,255,.25)}
.ntab:not(.active) .ntab-badge{background:var(--danger);color:#fff}

.notif-section{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:20px}
.ns-header{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.ns-title{font-family:var(--font-display-alt);font-size:14px;font-weight:600;color:var(--text)}
.ns-count{background:var(--accent-soft);color:var(--accent);font-size:11px;font-weight:600;padding:2px 8px;border-radius:50px}

.notif-item{display:flex;align-items:flex-start;gap:12px;padding:14px 20px;border-bottom:1px solid var(--border);transition:background .15s}
.notif-item:last-child{border-bottom:none}
.notif-item:hover{background:var(--bg)}
.ni-av{width:40px;height:40px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display-alt);font-weight:600;font-size:13px;color:#fff;flex-shrink:0;overflow:hidden}
.ni-av img{width:100%;height:100%;object-fit:cover}
.ni-av.green{background:var(--success)}
.ni-info{flex:1;min-width:0}
.ni-name{font-size:13px;font-weight:600;color:var(--text)}
.ni-detail{font-size:12.5px;color:var(--text-2);margin-top:3px;line-height:1.5}
.ni-time{font-size:11px;color:var(--text-3);margin-top:4px}
.ni-amount{font-family:var(--font-display);font-size:15px;font-weight:400;color:var(--text);flex-shrink:0;white-space:nowrap;line-height:1.2}
.ni-amount-devise{font-size:11px;font-weight:600;color:var(--text-3);margin-left:4px;font-family:var(--font-body)}
.ni-type{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:2px 8px;border-radius:8px;background:var(--accent-soft);color:var(--accent);margin-top:4px}
.empty-notif{text-align:center;padding:40px;color:var(--text-3);font-size:13px}
.ni-link{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--accent);text-decoration:none;padding:5px 10px;border-radius:var(--radius-sm);border:1.5px solid rgba(23,61,255,.2);background:var(--accent-soft);transition:all .18s;flex-shrink:0}
.ni-link:hover{background:var(--accent);color:#fff}
.ni-link svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.5}
.tab-panel{display:none}
.tab-panel.active{display:block}
/* Page sobre (21/12/2026, D-055) : avatars neutres, étiquettes en contour, compteurs discrets */
.ni-av,.ni-av.green{background:rgba(127,127,127,.14);color:var(--text)}
.ni-type{background:transparent;border:1px solid var(--border);color:var(--text-2)}
.ns-count{background:rgba(127,127,127,.12);color:var(--text-2)}
.ntab:not(.active) .ntab-badge{background:rgba(127,127,127,.14);color:var(--text-2)}
.ni-link{border-color:var(--border);background:transparent;color:var(--text)}
.ni-link:hover{background:var(--accent);border-color:var(--accent);color:#fff}
.notif-new-badge{background:var(--success);color:#fff;font-size:10px;font-weight:600;padding:2px 8px;border-radius:8px;margin-left:6px}

@media(max-width:600px){
    .notif-item{flex-wrap:wrap;gap:8px}
    .ni-amount,.ni-link{align-self:flex-start}
    .ns-header{flex-direction:column;align-items:flex-start}
}
</style>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('<span>Notifications</span>','Administration &rsaquo; Notifications',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>

<div class="content">

    <div class="notif-tabs">
        <button class="ntab active" onclick="switchTab('payments', this)">
            Paiements <span class="ntab-badge"><?= count($payments) ?></span>
        </button>
        <button class="ntab" onclick="switchTab('support', this)">
            Support sans réponse <span class="ntab-badge"><?= count($unreadMessages) ?></span>
        </button>
    </div>

    <!-- Payments panel -->
    <div class="tab-panel active" id="tab-payments">
        <div class="notif-section">
            <div class="ns-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2" width="18" height="18"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                <div class="ns-title">Tous les paiements réussis</div>
                <span class="ns-count"><?= count($payments) ?></span>
                <a href="<?= BASE_PATH ?>/admin/payment-history" style="margin-left:auto;font-size:12px;color:var(--accent);font-weight:600;text-decoration:none">Voir tout →</a>
            </div>
            <?php if(empty($payments)): ?>
                <div class="empty-notif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin-bottom:10px;opacity:.3"><rect x="1" y="4" width="22" height="16" rx="2"/></svg>
                    <div>Aucun paiement enregistré</div>
                </div>
            <?php else: ?>
                <?php foreach($payments as $pay): ?>
                <div class="notif-item">
                    <div class="ni-av green">
                        <?php if(!empty($pay['avatar_url'])): ?><img src="<?= htmlspecialchars($pay['avatar_url']) ?>" alt=""><?php else: ?><?= $pay['initials'] ?><?php endif; ?>
                    </div>
                    <div class="ni-info">
                        <div class="ni-name"><?= htmlspecialchars($pay['fullname']?:'Utilisateur') ?></div>
                        <div class="ni-detail"><?= htmlspecialchars($pay['email']??'') ?></div>
                        <span class="ni-type"><?= htmlspecialchars($pay['type_label']??'Paiement') ?></span>
                        <div class="ni-time"><?= $pay['time_ago'] ?> · <?= date('d/m/Y H:i', strtotime($pay['created_at'])) ?></div>
                    </div>
                    <div class="ni-amount"><?= number_format((float)$pay['montant'],0,',',' ') ?><span class="ni-amount-devise"><?= htmlspecialchars($pay['devise']??'XOF') ?></span></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Support panel -->
    <div class="tab-panel" id="tab-support">
        <div class="notif-section">
            <div class="ns-header">
                <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" width="18" height="18"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                <div class="ns-title">Messages support sans réponse</div>
                <span class="ns-count"><?= count($unreadMessages) ?></span>
                <a href="<?= BASE_PATH ?>/admin/support" style="margin-left:auto;font-size:12px;color:var(--accent);font-weight:600;text-decoration:none">Répondre →</a>
            </div>
            <?php if(empty($unreadMessages)): ?>
                <div class="empty-notif">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin-bottom:10px;opacity:.3"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                    <div>Aucun message en attente 🎉</div>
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
                    <a href="<?= BASE_PATH ?>/admin/support?user_id=<?= $msg['user_id'] ?>" class="ni-link">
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
    document.querySelectorAll('.ntab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
