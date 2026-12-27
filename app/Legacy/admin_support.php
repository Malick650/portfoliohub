<?php

$pageTitle  = 'Support';
$activePage = 'support';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('support');

// Handle admin reply via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    ph_header('Content-Type: application/json');
    $user_id = (int)($_POST['user_id'] ?? 0);
    $message = mb_substr(trim($_POST['message'] ?? ''), 0, 2000);
    // pièces jointes (19/12/2026, D-048) : mêmes règles et même stockage que le formulaire des utilisateurs
    $__files = array_values(array_filter((array) request()->file('files', [])));
    $__att = null;
    if ($__files) {
        if ($__err = \App\Support\Chat\SupportAttachments::validate($__files)) { echo json_encode(['success' => false, 'error' => $__err]); ph_exit(); }
        try { $__att = json_encode(\App\Support\Chat\SupportAttachments::store($user_id, $__files), JSON_UNESCAPED_UNICODE); }
        catch (\Throwable $__e) { echo json_encode(['success' => false, 'error' => 'Les fichiers n\'ont pas pu être enregistrés.']); ph_exit(); }
    }
    if ($user_id && ($message !== '' || $__att)) {
        try {
            $pdo = getDB();
            /* DDL gere par les migrations */
            // Migration colonne email_sent
            try { /* DDL gere par les migrations */ } catch(Exception $e2) {}

            // Insérer la réponse admin
            if ($__att) {
                $pdo->prepare("INSERT INTO support_messages (user_id, sender, message, attachments, is_read, email_sent, created_at) VALUES (?, 'admin', ?, ?, 0, 0, UTC_TIMESTAMP())")->execute([$user_id, $message, $__att]);
            } else {
                $pdo->prepare("INSERT INTO support_messages (user_id, sender, message, is_read, email_sent, created_at) VALUES (?, 'admin', ?, 0, 0, UTC_TIMESTAMP())")->execute([$user_id, $message]);
            }
            $newId = (int)$pdo->lastInsertId();

            // ── CORRECTION BUG : Marquer les messages de l'utilisateur comme lus ──
            // Cela empêche checkAndNotifyAdmin() de continuer à envoyer des emails aux admins
            $pdo->prepare("UPDATE support_messages SET is_read=1 WHERE user_id=? AND sender='user' AND is_read=0")->execute([$user_id]);

            // ── Notification interne utilisateur ──
            try {
                $pdo->prepare("INSERT INTO portfolio_notifications (user_id, type, message, is_read, created_at) VALUES (?, 'support', ?, 0, NOW())")->execute([$user_id, 'Nouvelle réponse du support']);
            } catch(Exception $e3) {}

            // ── Envoyer email à l'UTILISATEUR (pas aux admins) ──
            // après la réponse (D-054) : la réponse de l'équipe s'affiche sans attendre l'envoi SMTP
            $__txt = \App\Support\Chat\SupportAttachments::emailText($message, $__att);
            \Illuminate\Support\defer(fn () => sendAdminReplyEmailToUser($pdo, $user_id, $__txt, $newId));

            echo json_encode(['success' => true, 'time' => date('d/m/Y à H:i')]);
        } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    } else { echo json_encode(['success'=>false,'error'=>'Données invalides']); }
    ph_exit();
}

// ─────────────────────────────────────────────────────────────
// Envoie l'email de réponse du support à l'UTILISATEUR
// Jamais aux admins
// ─────────────────────────────────────────────────────────────
function sendAdminReplyEmailToUser(PDO $pdo, int $userId, string $message, int $msgId): void {
    try {
        $stmt = $pdo->prepare("SELECT email, fullname FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || empty($user['email'])) return;

        $toEmail  = $user['email'];
        $toName   = $user['fullname'] ?? 'Utilisateur';
        $prenom   = explode(' ', trim($toName))[0] ?: $toName;

        $appName    = defined('APP_NAME')  ? APP_NAME  : 'PortfolioHub';
        $appUrl     = defined('APP_URL')   ? APP_URL   : '';
        $basePath   = defined('BASE_PATH') ? BASE_PATH : '';
        $supportUrl = $appUrl . $basePath . '/utilisateur/support';

        $time = date('d/m/Y à H:i');
        $msgHtml = '<div style="background:#f4f3ff;border-left:4px solid #173dff;padding:12px 16px;margin:8px 0;border-radius:4px">'
                 . '<div style="font-size:11px;color:var(--accent-texte, #173dff);margin-bottom:6px">Support · ' . $time . '</div>'
                 . '<div style="color:#1a1a2c;font-size:14px">' . nl2br(htmlspecialchars($message)) . '</div>'
                 . '</div>';

        $subject = "[{$appName}] Le support vous a répondu";
        $body = "
<html><body style=\"font-family:Arial,sans-serif;background:#f4f3ff;margin:0;padding:20px\">
<div style=\"max-width:560px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(23,61,255,.15)\">
  <div style=\"background:#173dff;padding:24px 28px\">
    <h2 style=\"color:#fff;margin:0;font-size:18px\">{$appName} — Support</h2>
    <p style=\"color:rgba(255,255,255,.75);margin:6px 0 0;font-size:13px\">Vous avez un nouveau message de notre équipe</p>
  </div>
  <div style=\"padding:24px 28px\">
    <p style=\"color:#1a1a2c;font-size:15px;margin:0 0 16px\">
      Bonjour <strong>" . htmlspecialchars($prenom) . "</strong>,<br>
      Notre équipe a répondu à votre demande de support :
    </p>
    {$msgHtml}
    <div style=\"margin-top:24px;text-align:center\">
      <a href=\"{$supportUrl}\" style=\"display:inline-block;background:#173dff;color:#fff;padding:12px 28px;border-radius:50px;text-decoration:none;font-weight:600;font-size:14px\">
        Voir et répondre →
      </a>
    </div>
  </div>
  <div style=\"padding:16px 28px;background:#f4f3ff;font-size:11px;color:#94a3b8;text-align:center\">
    {$appName} · Notification automatique — connectez-vous pour répondre.
  </div>
</div>
</body></html>";

        $autoload = base_path('vendor/autoload.php');
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer') && file_exists($autoload)) require_once $autoload;
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) return;

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = "Bonjour {$prenom},\n\nLe support vous a répondu :\n\n{$message}\n\nVoir : {$supportUrl}\n\n— {$appName}";
        $mail->send();

        // Marquer le message admin comme email_sent=1
        try { $pdo->prepare("UPDATE support_messages SET email_sent=1 WHERE id=?")->execute([$msgId]); } catch(Exception $e4) {}

    } catch(Exception $e) { /* Silencieux */ }
}

// Mark messages as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    ph_header('Content-Type: application/json');
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id) {
        try {
            $pdo = getDB();
            $pdo->prepare("UPDATE support_messages SET is_read=1 WHERE user_id=? AND sender='user' AND is_read=0")->execute([$user_id]);
            echo json_encode(['success'=>true]);
        } catch(Exception $e) { echo json_encode(['success'=>false]); }
    } else { echo json_encode(['success'=>false]); }
    ph_exit();
}

// Load all conversations
$conversations = [];
$preselectedUserId = (int)($_GET['user_id'] ?? 0);
try {
    $conversations = \App\Support\Chat\Discussions::liste();
    foreach($conversations as &$c) {
        $diff = time() - strtotime($c['last_msg_at']);
        if ($diff < 60) $c['last_time'] = 'maintenant';
        elseif ($diff < 3600) $c['last_time'] = floor($diff/60).'min';
        elseif ($diff < 86400) $c['last_time'] = floor($diff/3600).'h';
        elseif ($diff < 172800) $c['last_time'] = 'Hier';
        else $c['last_time'] = date('d/m', strtotime($c['last_msg_at']));
    }
    unset($c);
} catch(Exception $e) { $conversations = []; }

$totalUnread = count(array_filter(array_column($conversations, 'unread'))); // discussions non lues
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, interactive-widget=resizes-content">
<title>Support — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
:root {
    --font-display: 'Instrument Serif', Georgia, serif;
    --font-display-alt: 'Syne', sans-serif;
    --font-body: 'Nunito', sans-serif;
}
/* ─── Support Layout ─────────────────────────────────────── */
.support-wrap{display:flex;height:calc(100vh - var(--topbar-h) - 48px);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;background:var(--surface)}

/* List pane */
.conv-pane{width:340px;min-width:340px;border-right:1px solid var(--border);display:flex;flex-direction:column;background:var(--surface)}
.conv-header{padding:16px;border-bottom:1px solid var(--border);flex-shrink:0}
.conv-header-title{font-family:var(--font-display);font-size:17px;font-weight:400;font-style:italic;color:var(--text);margin-bottom:10px;display:flex;align-items:center;gap:8px}
.unread-badge{background:var(--danger);color:#fff;font-size:10px;font-weight:600;padding:2px 7px;border-radius:8px}
.conv-search-wrap{position:relative}
.conv-search-wrap svg{position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;stroke:var(--text-3);fill:none;stroke-width:2}
.conv-search{width:100%;padding:8px 12px 8px 32px;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:12.5px;color:var(--text);outline:none;transition:border-color .18s;background:var(--bg)}
.conv-search:focus{border-color:var(--accent)}
.conv-list{flex:1;overflow-y:auto}
.conv-item{display:flex;align-items:flex-start;gap:10px;padding:14px 16px;cursor:pointer;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s;position:relative}
.conv-item:hover{background:var(--bg)}
.conv-item.active{background:var(--accent-soft)}
.conv-item.active .conv-name{color:var(--accent-texte, var(--accent))}
.conv-av{width:44px;height:44px;border-radius:12px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:16px;color:#fff;flex-shrink:0;overflow:hidden;position:relative}
.conv-av img{width:100%;height:100%;object-fit:cover}
.conv-body{flex:1;min-width:0}
.conv-top-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:3px}
.conv-name{font-size:13.5px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;min-width:0}
.conv-time{font-size:10.5px;color:var(--text-3);flex-shrink:0;margin-left:6px}
.conv-preview{font-size:12px;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.conv-badge{background:var(--danger);color:#fff;font-size:10px;font-weight:600;padding:1px 6px;border-radius:8px;min-width:18px;text-align:center;flex-shrink:0;margin-left:4px}
.conv-empty{text-align:center;padding:40px 20px;color:var(--text-3);font-size:13px}

/* Chat pane */
.chat-pane{flex:1;display:flex;flex-direction:column;min-width:0;background:var(--bg)}
.chat-header{padding:14px 20px;background:var(--surface);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;flex-shrink:0}
.back-btn{display:none;width:34px;height:34px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.back-btn svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2}
.back-btn:hover{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.chat-header-av{width:42px;height:42px;border-radius:12px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:15px;color:#fff;flex-shrink:0;overflow:hidden}
.chat-header-av img{width:100%;height:100%;object-fit:cover}
.chat-header-info{flex:1;min-width:0}
.chat-header-name{font-family:var(--font-display);font-size:16px;font-weight:400;font-style:italic;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.chat-header-email{font-size:11.5px;color:var(--text-3);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-family:var(--font-body)}
.chat-messages{flex:1;overflow-y:auto;padding:16px 20px;display:flex;flex-direction:column;gap:8px}
.chat-placeholder{display:flex;align-items:center;justify-content:center;height:100%;text-align:center;color:var(--text-3);font-size:13px;padding:20px}
.msg-row{display:flex;gap:8px;max-width:80%;animation:msgIn .18s ease}
.msg-row.from-admin{flex-direction:row-reverse;align-self:flex-end}
@keyframes msgIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
.msg-av{width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:12px;color:#fff;flex-shrink:0;background:var(--accent);margin-top:auto;overflow:hidden}
.msg-av.admin-av{background:var(--success)}
.msg-content{min-width:0}
.msg-bubble{padding:10px 14px;border-radius:16px;font-size:13px;line-height:1.55;word-break:break-word}
.msg-bubble.user-msg{background:var(--surface);color:var(--text);border-radius:16px 16px 16px 4px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.msg-bubble.admin-msg{background:var(--accent);color:#fff;border-radius:16px 16px 4px 16px}
/* Pièces jointes envoyées dans la conversation */
.att-wrap{display:flex;flex-direction:column;gap:6px;margin-top:4px}
.from-admin .att-wrap{align-items:flex-end}
.att-imgs{display:flex;flex-wrap:wrap;gap:6px}
.att-img{display:block;border-radius:12px;overflow:hidden;border:1px solid var(--border);background:var(--surface);line-height:0}
.att-img img{display:block;max-width:240px;max-height:200px;object-fit:cover}
.att-file{display:flex;align-items:center;gap:10px;max-width:280px;padding:9px 12px;border-radius:12px;border:1px solid var(--border);background:var(--surface);color:var(--text);text-decoration:none;font-size:12.5px}
.att-file:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.att-file svg{flex-shrink:0}
.att-file span{min-width:0;display:flex;flex-direction:column}
.att-file b{font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.att-file i{font-style:normal;font-size:11px;color:var(--text-3)}
.msg-time{font-size:10px;color:var(--text-3);margin-top:4px;padding:0 4px;display:flex;align-items:center;gap:4px}
.from-admin .msg-time{justify-content:flex-end}
.msg-sender-name{font-size:10.5px;font-weight:600;color:var(--text-3);padding:0 4px;margin-bottom:3px}
.from-admin .msg-sender-name{text-align:right}
.msg-date-sep{display:flex;align-items:center;gap:12px;margin:12px 0;font-size:10.5px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0}
.msg-date-sep::before,.msg-date-sep::after{content:'';flex:1;height:1px;background:var(--border)}
.msg-date-sep span{flex-shrink:0;background:var(--bg);padding:0 8px;border-radius:20px;border:1px solid var(--border)}
.chat-footer{padding:12px 16px;background:var(--surface);border-top:1px solid var(--border);display:flex;gap:8px;flex-shrink:0;align-items:flex-end}
.reply-input{flex:1;padding:10px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);outline:none;resize:none;min-height:42px;max-height:120px;transition:border-color .18s;background:var(--bg);line-height:1.5}
.reply-input:focus{border-color:var(--accent)}
.as-composer{position:relative;flex-direction:column;align-items:stretch!important;gap:8px}
.as-quick{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}.as-quick::-webkit-scrollbar{display:none}
.as-quick button{flex:0 0 auto;padding:5px 11px;border:1px solid var(--border);border-radius:8px;background:transparent;color:var(--text-2);font:inherit;font-size:12px;font-weight:600;cursor:pointer}
.as-quick button:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.as-bar{display:flex;align-items:flex-end;gap:6px}
.as-pill{flex:1;display:flex;align-items:flex-end;gap:2px;min-width:0}
.as-pill .reply-input{flex:1;min-width:0;width:100%}
.as-tool{flex:0 0 auto;width:38px;height:40px;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;color:var(--accent-texte, var(--accent));cursor:pointer}
.as-tool:hover,.as-tool[aria-expanded=true]{background:var(--accent-soft)}
.as-tool svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.send-btn .as-like{display:none}
.send-btn[data-mode=like] .as-like{display:block;width:23px;height:23px;fill:currentColor;stroke:none}.send-btn[data-mode=like] .as-plane,.send-btn[data-mode=like] .as-send-t{display:none}
.send-btn[data-mode=like]{width:42px;padding:0;justify-content:center;border-radius:50%;background:transparent;color:var(--accent-texte, var(--accent))}.send-btn[data-mode=like]:hover{background:var(--accent-soft)}
.as-tray{display:flex;flex-wrap:wrap;gap:6px}.as-tray[hidden]{display:none}
.as-tray span{display:inline-flex;align-items:center;gap:6px;max-width:220px;padding:5px 6px 5px 10px;border:1px solid var(--border);border-radius:8px;font-size:12px}
.as-tray span b{font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.as-tray span button{border:0;background:transparent;color:var(--text-3);font-size:15px;cursor:pointer;line-height:1}
.as-emoji{position:absolute;right:14px;bottom:calc(100% + 6px);z-index:20;width:300px;max-height:240px;overflow-y:auto;display:grid;grid-template-columns:repeat(8,1fr);gap:2px;padding:8px;border:1px solid var(--border);border-radius:12px;background:var(--surface);box-shadow:0 12px 32px rgba(0,0,0,.25)}
.as-emoji[hidden]{display:none}
.as-emoji button{border:0;background:transparent;font-size:20px;padding:4px;border-radius:6px;cursor:pointer}.as-emoji button:hover{background:var(--accent-soft)}
.send-btn{padding:0 18px;height:42px;min-height:42px;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;transition:background .18s;flex-shrink:0;align-self:flex-end;white-space:nowrap}
.send-btn:hover{background:#3250d4}
.send-btn:disabled{opacity:.6;pointer-events:none}
.send-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.5}

/* Mobile: show list pane or chat pane alternately */
@media(max-width:900px){
    /* Support wrap : hauteur totale disponible, pas de débordement */
    .support-wrap{
        flex-direction:column;
        height:calc(100dvh - var(--topbar-h));
        width:100%;
        overflow:hidden;
    }
    .conv-pane{width:100%;min-width:0;border-right:none;border-bottom:1px solid var(--border)}
    .back-btn{display:flex}

    /* Quand une conversation est ouverte : masquer la liste, afficher le chat en plein écran */
    .support-wrap.chat-open .conv-pane{display:none}
    .support-wrap.chat-open .chat-pane{
        display:flex;
        flex-direction:column;
        flex:1;
        width:100%;
        min-height:0;       /* essentiel : permet au flex-child de rétrécir */
        overflow:hidden;    /* empêche le débordement vertical */
        height:100%;
    }
    .support-wrap:not(.chat-open) .chat-pane{display:none}
    .support-wrap:not(.chat-open) .conv-pane{display:flex;flex:1;width:100%}

    /* Zone messages : occupe l'espace restant, scroll interne */
    .chat-messages{
        flex:1;
        min-height:0;        /* essentiel pour que flex:1 fonctionne correctement */
        overflow-y:auto;
        -webkit-overflow-scrolling:touch;
    }

    /* Footer de réponse : toujours visible, jamais compressé */
    .chat-footer{
        flex-shrink:0 !important;
        display:flex !important;
        align-items:stretch !important;
        position:relative;
        z-index:10;
        background:var(--surface);
        border-top:1px solid var(--border);
        padding:10px 12px;
    }
    /* Assurer que le footer s'affiche bien quand le chat est ouvert */
    .support-wrap.chat-open #chatFooter{
        display:flex !important;
        flex-shrink:0 !important;
        align-items:stretch !important;
    }

    /* Prevent iOS keyboard zoom */
    .reply-input{font-size:16px}
    .send-btn .as-send-t{display:none}
}
@media(max-width:640px){
    .content{padding:0!important}
    .support-wrap{
        height:calc(100dvh - var(--topbar-h));
        border-radius:0;
        border-left:none;
        border-right:none;
        overflow:hidden;
    }
    .chat-header{padding:12px 14px}
    .chat-footer{padding:10px 12px}
    .conv-header{padding:12px}
    .chat-messages{padding:12px 14px}
    .msg-row{max-width:88%}
    html body .chat-messages{padding:10px 6px!important}
    .msg-row .msg-av{display:none}
}
</style>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php
$titleHtml = '<span>Support</span>';
if($totalUnread>0) $titleHtml .= ' <span style="background:var(--danger);color:#fff;font-size:10px;font-weight:600;padding:2px 8px;border-radius:50px;margin-left:6px">'.$totalUnread.' non lue'.($totalUnread>1?'s':'').'</span>';
adminTopbar($titleHtml,'Administration &rsaquo; Support',$totalNotifs,$adminInitials,$adminAvatar,$adminName);
?>

<div class="content" style="padding:16px 20px;height:calc(100vh - var(--topbar-h))">

    <div class="support-wrap" id="supportWrap">

        <!-- Conversation List -->
        <div class="conv-pane">
            <div class="conv-header">
                <div class="conv-header-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="17" height="17"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                    Discussions
                    <?php if($totalUnread>0): ?>
                    <span class="unread-badge"><?= $totalUnread ?></span>
                    <?php endif; ?>
                </div>
                <div class="conv-search-wrap">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" class="conv-search" id="convSearch" placeholder="Rechercher...">
                </div>
            </div>
            <div class="conv-list" id="convList">
                <?php if(empty($conversations)): ?>
                <div class="conv-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" style="margin-bottom:10px;opacity:.4"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                    <div>Aucun message de support</div>
                </div>
                <?php else: ?>
                    <?php foreach($conversations as $c): ?>
                    <div class="conv-item"
                        data-user-id="<?= $c['id'] ?>"
                        data-name="<?= htmlspecialchars($c['fullname']?:$c['email']) ?>"
                        data-email="<?= htmlspecialchars($c['email']) ?>"
                        data-av="<?= htmlspecialchars($c['avatar_url']??'') ?>"
                        data-initials="<?= htmlspecialchars($c['initials']) ?>">
                        <div class="conv-av">
                            <?php if($c['avatar_url']): ?><img src="<?= htmlspecialchars($c['avatar_url']) ?>" alt=""><?php else: ?><?= $c['initials'] ?><?php endif; ?>
                        </div>
                        <div class="conv-body">
                            <div class="conv-top-row">
                                <span class="conv-name"><?= htmlspecialchars($c['fullname']?:$c['email']) ?></span>
                                <span class="conv-time" data-ts="<?= htmlspecialchars((string) $c['last_msg_at']) ?>"><?= $c['last_time'] ?></span>
                                <?php if($c['unread']>0): ?>
                                <span class="conv-badge" id="badge-<?= $c['id'] ?>"><?= $c['unread'] ?></span>
                                <?php else: ?>
                                <span id="badge-<?= $c['id'] ?>" style="display:none" class="conv-badge"></span>
                                <?php endif; ?>
                            </div>
                            <div class="conv-preview"><?= htmlspecialchars(mb_substr($c['last_msg']??'',0,60)) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-pane" id="chatPane">
            <div class="chat-header" id="chatHeader">
                <button class="back-btn" onclick="closeChat()" title="Retour">
                    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <div class="chat-header-av" id="chatHeaderAv"></div>
                <div class="chat-header-info">
                    <div class="chat-header-name" id="chatHeaderName">Sélectionnez une conversation</div>
                    <div class="chat-header-email" id="chatHeaderEmail">pour commencer</div>
                </div>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="chat-placeholder" id="chatPlaceholder">
                    <div>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48" style="margin-bottom:12px;opacity:.3"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                        <div style="font-size:14px;font-weight:600">Sélectionnez une conversation</div>
                        <div style="font-size:12px;margin-top:4px">pour voir les messages</div>
                    </div>
                </div>
            </div>
            <!-- Zone de saisie : mêmes options que le formulaire des utilisateurs (fichier, photo, emoji, pouce levé), 19/12/2026 -->
            <div class="chat-footer as-composer" id="chatFooter" style="display:none">
                <div class="as-quick" id="asQuick">
                    <button type="button" data-as-q="Bonjour, merci pour votre message. Je regarde cela tout de suite.">Je regarde</button>
                    <button type="button" data-as-q="Pouvez-vous nous envoyer une capture d'écran de la page concernée ?">Demander une capture</button>
                    <button type="button" data-as-q="C'est corrigé. Pouvez-vous réessayer et nous dire si tout fonctionne ?">C'est corrigé</button>
                    <button type="button" data-as-q="Votre paiement est bien confirmé, votre abonnement est actif.">Paiement confirmé</button>
                </div>
                <div class="as-tray" id="asTray" hidden></div>
                <div class="as-bar">
                    <button type="button" class="as-tool" id="asAttach" title="Joindre un fichier" aria-label="Joindre un fichier"><svg viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg></button>
                    <button type="button" class="as-tool" id="asPhoto" title="Envoyer une photo" aria-label="Envoyer une photo"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.6"/><path d="M21 15l-5-5L5 21"/></svg></button>
                    <div class="as-pill">
                        <textarea class="reply-input" id="replyInput" placeholder="Écrire une réponse…" rows="1" maxlength="2000"></textarea>
                        <button type="button" class="as-tool as-emo" id="asEmojiBtn" title="Emoji" aria-label="Choisir un emoji" aria-expanded="false"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></svg></button>
                    </div>
                    <button class="send-btn" id="sendBtn" onclick="sendReply()" data-mode="like" aria-label="Envoyer un pouce levé">
                        <svg class="as-like" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 21h4V9H2v12zm20-11a2 2 0 00-2-2h-6.3l.95-4.57.03-.32a1.5 1.5 0 00-.44-1.06L13.17 1 6.59 7.59A2 2 0 006 9v10a2 2 0 002 2h9a2 2 0 001.84-1.22l3.02-7.05A2 2 0 0022 12v-2z"/></svg>
                        <svg class="as-plane" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        <span class="as-send-t">Envoyer</span>
                    </button>
                </div>
                <div class="as-emoji" id="asEmoji" hidden></div>
                <input type="file" id="asFileAny" multiple hidden accept="<?= htmlspecialchars(\App\Support\Chat\SupportAttachments::acceptAttribute()) ?>">
                <input type="file" id="asFileImg" multiple hidden accept="image/jpeg,image/png,image/gif,image/webp">
            </div>
        </div>
    </div>

</div>
</div>

<?php adminFooterScripts(); ?>
<script>
const BASE = '<?= BASE_PATH ?>';
let currentUserId = null;
let lastMsgId = 0;
let currentAdminName = '<?= addslashes($adminName) ?>';
let currentAdminInitials = '<?= addslashes($adminInitials) ?>';

// ── Conversation search ───────────────────────────────────────
document.getElementById('convSearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('.conv-item').forEach(item => {
        const name = item.getAttribute('data-name').toLowerCase();
        const email = item.getAttribute('data-email').toLowerCase();
        item.style.display = (name.includes(q) || email.includes(q)) ? '' : 'none';
    });
});

// ── Open conversation ─────────────────────────────────────────
document.getElementById('convList').addEventListener('click', e => {
    const item = e.target.closest('.conv-item');
    if (item) openConversation(item);
});

// Auto-open if user_id in URL
const urlUserId = <?= $preselectedUserId ?: 'null' ?>;
if (urlUserId) {
    const item = document.querySelector(`.conv-item[data-user-id="${urlUserId}"]`);
    if (item) { setTimeout(() => openConversation(item), 100); }
}

function openConversation(item) {
    document.querySelectorAll('.conv-item').forEach(c => c.classList.remove('active'));
    item.classList.add('active');

    const userId   = parseInt(item.getAttribute('data-user-id'));
    const name     = item.getAttribute('data-name');
    const email    = item.getAttribute('data-email');
    const av       = item.getAttribute('data-av');
    const initials = item.getAttribute('data-initials');

    currentUserId = userId;
    lastMsgId = 0;

    // Update header
    const chatAv = document.getElementById('chatHeaderAv');
    chatAv.innerHTML = av ? `<img src="${escHtml(av)}" alt="" style="width:100%;height:100%;object-fit:cover">` : escHtml(initials);
    document.getElementById('chatHeaderName').textContent = name;
    document.getElementById('chatHeaderEmail').textContent = email;
    document.getElementById('chatFooter').style.display = 'flex';
    const _ph = document.getElementById('chatPlaceholder');
    if (_ph) _ph.style.display = 'none';

    // Mobile: switch to chat view
    document.getElementById('supportWrap').classList.add('chat-open');

    // Mark as read
    fetch(window.location.href, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `action=mark_read&user_id=${userId}`
    }).then(() => {
        const badge = document.getElementById(`badge-${userId}`);
        if (badge) { badge.textContent=''; badge.style.display='none'; }
    });

    // Clear old messages and load
    document.getElementById('chatMessages').innerHTML = '<div class="chat-placeholder"><div style="opacity:.5;font-size:12px">Chargement...</div></div>';
    loadMessages(userId, true);

}

function closeChat() {
    document.getElementById('supportWrap').classList.remove('chat-open');
    document.querySelectorAll('.conv-item').forEach(c => c.classList.remove('active'));
    currentUserId = null;
}

let loadBusy = false;
function loadMessages(userId, fullReload) {
    const requestedUserId = userId; // capture at call time
    loadBusy = true;
    const stop = new AbortController(), garde = setTimeout(() => stop.abort(), 12000);   // une demande perdue ne bloque pas les suivantes
    fetch(`${BASE}/api/admin/support/messages?liste=1&user_id=${userId || 0}&apres=${fullReload ? 0 : lastMsgId}`, { cache: 'no-store', signal: stop.signal })
    .finally(() => { clearTimeout(garde); loadBusy = false; })
    .then(r => r.json())
    .then(data => {
        if (data.maintenant) regler(data.maintenant);
        if (data.discussions) peindreDiscussions(data.discussions);
        if (!requestedUserId) return;
        // Ignore response if user switched conversation
        if (currentUserId !== requestedUserId) return;
        if (!data.success) {
            if (fullReload) document.getElementById('chatMessages').innerHTML = '<div class="chat-placeholder"><div style="color:var(--danger)">Erreur de chargement</div></div>';
            return;
        }
        if (data.inchange) return;
        const msgs = data.messages || [];
        if (msgs.length === 0) {
            if (fullReload) document.getElementById('chatMessages').innerHTML = '<div class="chat-placeholder"><div style="opacity:.5;font-size:12px">Aucun message</div></div>';
            return;
        }

        const lastId = msgs[msgs.length-1].id;
        if (!fullReload && lastId <= lastMsgId) return; // no new messages
        lastMsgId = lastId;

        renderMessages(msgs);
        const ligne = document.querySelector(`.conv-item[data-user-id="${requestedUserId}"] .conv-time`);
        if (ligne) { ligne.dataset.ts = msgs[msgs.length-1].created_at; ligne.textContent = formatListTime(ligne.dataset.ts); }
    })
    .catch(() => {
        if (currentUserId !== requestedUserId) return;
        if (fullReload) document.getElementById('chatMessages').innerHTML = '<div class="chat-placeholder"><div style="color:var(--danger)">Erreur de chargement</div></div>';
    });
}

// Temps écoulé recalculé en continu, sur l'horloge du serveur (dates en UTC).
let PH_SKEW = <?= time() ?> * 1000 - Date.now();
// une page lente à arriver décale l'horloge : chaque réponse du serveur la corrige
function regler(maintenant) { const k = maintenant * 1000 - Date.now(); if (k > PH_SKEW + 500) { PH_SKEW = k; refreshTimes(); } }
function phAge(dateStr) { return Math.floor((Date.now() + PH_SKEW - new Date(dateStr.replace(' ','T')+'Z').getTime()) / 1000); }
function formatListTime(dateStr) {
    const s = phAge(dateStr);
    if (s < 60) return 'maintenant';
    if (s < 3600) return Math.floor(s/60) + 'min';
    if (s < 86400) return Math.floor(s/3600) + 'h';
    if (s < 172800) return 'Hier';
    return new Date(dateStr.replace(' ','T')+'Z').toLocaleDateString('fr-FR',{day:'2-digit',month:'2-digit'});
}
function refreshTimes() {
    document.querySelectorAll('.ph-rel[data-ts]').forEach(e => { e.textContent = formatRelTime(e.dataset.ts); });
    document.querySelectorAll('.conv-time[data-ts]').forEach(e => { e.textContent = formatListTime(e.dataset.ts); });
}
setInterval(refreshTimes, 5000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshTimes(); });

function formatRelTime(dateStr) {
    if (!dateStr) return '';
    const utcStr = dateStr.replace(' ','T')+'Z';
    const diff = phAge(dateStr);
    if (diff < 10)     return "À l'instant";
    if (diff < 60)     return 'Il y a ' + diff + ' s';
    if (diff < 3600)   return 'Il y a ' + Math.floor(diff/60) + ' min';
    if (diff < 86400)  return 'Il y a ' + Math.floor(diff/3600) + 'h';
    if (diff < 172800) return 'Hier';
    const d = new Date(utcStr);
    return d.toLocaleDateString('fr-FR',{day:'2-digit',month:'2-digit',year:'numeric'})
        +' à '+d.toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'});
}

function renderMessages(messages) {
    const container = document.getElementById('chatMessages');
    const wasBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 80;
    const userName   = document.getElementById('chatHeaderName')?.textContent || 'Utilisateur';
    const userIni    = (userName.trim().split(' ').map(w=>w[0]||''). join('').substring(0,2)||'U').toUpperCase();
    const userAv     = document.querySelector('.conv-item.active')?.getAttribute('data-av') || '';

    let lastDate = '';
    container.innerHTML = messages.map(m => {
        const isAdmin = m.sender === 'admin';
        const msgDate = (m.created_at||'').substring(0,10);
        let dateSep = '';
        if (msgDate && msgDate !== lastDate) {
            lastDate = msgDate;
            const today = new Date().toISOString().substring(0,10);
            const yest  = new Date(Date.now()-86400000).toISOString().substring(0,10);
            const lbl   = msgDate===today ? "Aujourd'hui" : msgDate===yest ? 'Hier' : msgDate.split('-').reverse().join('/');
            dateSep = `<div class="msg-date-sep"><span>${lbl}</span></div>`;
        }
        const avHtml = isAdmin
            ? `<div class="msg-av admin-av">${escHtml(currentAdminInitials||'A')}</div>`
            : (userAv
                ? `<div class="msg-av"><img src="${escHtml(userAv)}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"></div>`
                : `<div class="msg-av">${escHtml(userIni)}</div>`);
        const senderLbl = isAdmin ? escHtml(currentAdminName||'Admin') : escHtml(userName);
        const timeStr = `<span class="ph-rel" data-ts="${escHtml(m.created_at||'')}">${formatRelTime(m.created_at)}</span>`;
        return `${dateSep}<div class="msg-row${isAdmin?' from-admin':''}">
            ${avHtml}
            <div class="msg-content">
                <div class="msg-sender-name">${senderLbl}</div>
                ${m.message ? `<div class="msg-bubble ${isAdmin?'admin-msg':'user-msg'}">${escHtml(m.message)}</div>` : ''}
                ${renderAttachments(m.attachments)}
                <div class="msg-time"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="10" height="10" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> ${timeStr}</div>
            </div>
        </div>`;
    }).join('');

    container.scrollTop = container.scrollHeight;
}

/* Liste des discussions en direct : nouveau message, nouvelle personne, compteur et ordre, sans recharger la page. */
let discussionsVues = '';
function peindreDiscussions(liste) {
    const cle = JSON.stringify(liste) + '|' + currentUserId;
    if (cle === discussionsVues) return;
    discussionsVues = cle;
    const boite = document.getElementById('convList');
    if (!liste.length) return;
    boite.querySelector('.conv-empty')?.remove();
    const q = document.getElementById('convSearch').value.toLowerCase();
    liste.forEach((c, i) => {
        let el = boite.querySelector(`.conv-item[data-user-id="${c.id}"]`);
        if (!el) {
            el = document.createElement('div');
            el.className = 'conv-item';
            el.innerHTML = `<div class="conv-av"></div><div class="conv-body"><div class="conv-top-row"><span class="conv-name"></span><span class="conv-time"></span><span class="conv-badge" id="badge-${c.id}" style="display:none"></span></div><div class="conv-preview"></div></div>`;
            el.dataset.userId = c.id;
            el.querySelector('.conv-av').innerHTML = c.avatar_url ? `<img src="${escHtml(c.avatar_url).replace(/"/g, '&quot;')}" alt="">` : escHtml(c.initials);
            el.querySelector('.conv-name').textContent = c.fullname;
            Object.assign(el.dataset, { name: c.fullname, email: c.email, av: c.avatar_url, initials: c.initials });
        }
        const badge = el.querySelector('.conv-badge'), n = c.id === currentUserId ? 0 : c.unread;
        badge.textContent = n || ''; badge.style.display = n ? '' : 'none';
        el.querySelector('.conv-preview').textContent = c.last_msg;
        const h = el.querySelector('.conv-time'); h.dataset.ts = c.last_msg_at; h.textContent = formatListTime(c.last_msg_at);
        el.style.display = !q || c.fullname.toLowerCase().includes(q) || c.email.toLowerCase().includes(q) ? '' : 'none';
        if (boite.children[i] !== el) boite.insertBefore(el, boite.children[i] || null);
    });
}
// toutes les 2 s, jamais deux requêtes en même temps, en pause quand l'onglet est caché
setInterval(() => { if (!document.hidden && !loadBusy) loadMessages(currentUserId, false); }, 2000);

// Pièces jointes d'un message : images en vignettes (ouvertes dans un nouvel onglet), autres fichiers en cartes à télécharger.
// Les adresses viennent de /api/admin/support/messages (routes authentifiées) ; tout le texte est échappé.
function fmtSize(n) { return n >= 1048576 ? (n/1048576).toFixed(1).replace('.',',')+' Mo' : Math.max(1, Math.round(n/1024))+' Ko'; }
function renderAttachments(list) {
    if (!list || !list.length) return '';
    const imgs  = list.filter(a => a.image).map(a => `<a class="att-img" href="${escHtml(a.url)}" target="_blank" rel="noopener" title="${escHtml(a.name)}"><img src="${escHtml(a.url)}" alt="${escHtml(a.name)}" loading="lazy"></a>`).join('');
    const files = list.filter(a => !a.image).map(a => `<a class="att-file" href="${escHtml(a.url)}" download="${escHtml(a.name)}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/></svg><span><b>${escHtml(a.name)}</b><i>${fmtSize(a.size)}</i></span></a>`).join('');
    return `<div class="att-wrap">${imgs ? `<div class="att-imgs">${imgs}</div>` : ''}${files}</div>`;
}

function escHtml(s) {
    return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}

// ── Zone de saisie : fichiers, photos, emoji, pouce levé, réponses rapides (mêmes options que le formulaire des utilisateurs) ──
let asFiles = [];
const AS_MAX = <?= (int) \App\Support\Chat\SupportAttachments::MAX_FILES ?>, AS_MAX_B = <?= (int) \App\Support\Chat\SupportAttachments::MAX_BYTES ?>;
function asMode() { const b = document.getElementById('sendBtn'), t = document.getElementById('replyInput').value.trim(); const s = t !== '' || asFiles.length > 0; b.dataset.mode = s ? 'send' : 'like'; b.setAttribute('aria-label', s ? 'Envoyer' : 'Envoyer un pouce levé'); }
function asTray() {
    const tr = document.getElementById('asTray');
    tr.hidden = !asFiles.length;
    tr.innerHTML = asFiles.map((f, i) => `<span><b>${escHtml(f.name)}</b><i>${fmtSize(f.size)}</i><button type="button" data-as-rm="${i}" aria-label="Retirer">&times;</button></span>`).join('');
    asMode();
}
function asAdd(list) {
    for (const f of Array.from(list || [])) {
        if (asFiles.length >= AS_MAX) { showToast('Au maximum ' + AS_MAX + ' fichiers par message.', 'error'); break; }
        if (f.size > AS_MAX_B) { showToast(f.name + ' : fichier trop volumineux.', 'error'); continue; }
        asFiles.push(f);
    }
    asTray();
}
['asFileAny', 'asFileImg'].forEach(id => { const inp = document.getElementById(id); inp.addEventListener('change', () => { asAdd(inp.files); inp.value = ''; }); });
document.getElementById('asAttach').addEventListener('click', () => document.getElementById('asFileAny').click());
document.getElementById('asPhoto').addEventListener('click', () => document.getElementById('asFileImg').click());
document.getElementById('asTray').addEventListener('click', e => { const b = e.target.closest('[data-as-rm]'); if (b) { asFiles.splice(+b.dataset.asRm, 1); asTray(); } });
document.getElementById('asQuick').addEventListener('click', e => { const b = e.target.closest('[data-as-q]'); if (!b) return; const i = document.getElementById('replyInput'); i.value = b.dataset.asQ; i.focus(); i.dispatchEvent(new Event('input')); });
(function () {
    const pan = document.getElementById('asEmoji'), btn = document.getElementById('asEmojiBtn');
    const L = '😀 😃 😄 😁 😊 😉 🙂 😇 😍 🥰 😘 🤗 🤔 😅 😂 🙏 👍 👎 👌 👋 🤝 👏 💪 ✌️ ❤️ 💙 ✨ ⭐ 🔥 🎉 ✅ ❌ ⚠️ ❓ ❗ 💡 📎 📄 📝 📧 📅 ⏰ 🔒 🔑 🛠️ 🚀 💻 📱'.split(' ');
    pan.innerHTML = L.map(e => `<button type="button">${e}</button>`).join('');
    btn.addEventListener('click', () => { pan.hidden = !pan.hidden; btn.setAttribute('aria-expanded', String(!pan.hidden)); });
    pan.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const i = document.getElementById('replyInput'), p = i.selectionStart ?? i.value.length; i.value = i.value.slice(0, p) + b.textContent + i.value.slice(i.selectionEnd ?? p); i.focus(); asMode(); });
    document.addEventListener('click', e => { if (!pan.hidden && !pan.contains(e.target) && !btn.contains(e.target)) { pan.hidden = true; btn.setAttribute('aria-expanded', 'false'); } });
})();

function sendReply() {
    const input = document.getElementById('replyInput');
    let msg = input.value.trim();
    if (!currentUserId) return;
    if (!msg && !asFiles.length) msg = '👍';   // rien d'écrit : pouce levé, comme côté utilisateur

    const btn = document.getElementById('sendBtn');
    btn.disabled = true;
    // le message s'affiche dès l'envoi ; en cas d'échec, le texte revient dans la zone de saisie
    const boite = document.getElementById('chatMessages'), texte = input.value;
    boite.querySelector('.chat-placeholder')?.remove();
    boite.insertAdjacentHTML('beforeend', `<div class="msg-row from-admin" data-envoi><div class="msg-av admin-av">${escHtml(currentAdminInitials||'A')}</div><div class="msg-content"><div class="msg-bubble admin-msg">${escHtml(msg || asFiles.map(f => f.name).join(', '))}</div><div class="msg-time">Envoi en cours…</div></div></div>`);
    boite.scrollTop = boite.scrollHeight;
    const echec = m => { boite.querySelector('[data-envoi]')?.remove(); if (!input.value) input.value = texte; asMode(); showToast(m, 'error'); };
    const fd = new FormData();
    fd.append('action', 'reply'); fd.append('user_id', currentUserId); fd.append('message', msg);
    asFiles.forEach(f => fd.append('files[]', f, f.name));
    input.value = ''; input.style.height = 'auto';

    fetch(window.location.href, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            asFiles = []; asTray();
            loadMessages(currentUserId, true);
        } else {
            echec(data.error || 'Le message n\'a pas pu être envoyé.');
        }
        btn.disabled = false;
    })
    .catch(() => { echec('Connexion perdue : votre message est resté dans la zone de saisie.'); btn.disabled = false; });
}

document.getElementById('replyInput').addEventListener('input', function(){
    asMode();
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});
document.getElementById('replyInput').addEventListener('keydown', function(e){
    // Entrée envoie, Maj + Entrée = nouvelle ligne (comme côté utilisateur) ; sur téléphone, Entrée = nouvelle ligne
    if (e.key === 'Enter' && !e.isComposing && (e.ctrlKey || e.metaKey || (!matchMedia('(pointer:coarse)').matches && !e.shiftKey))) {
        e.preventDefault(); sendReply();
    }
});
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script>
/* Téléphone : la discussion suit la hauteur réellement visible quand le clavier est ouvert */
(function(){
  var vv = window.visualViewport, w = document.querySelector('.support-wrap');
  if (!vv || !w) return;
  function fit(){
    var a = document.activeElement, typing = a && /^(INPUT|TEXTAREA)$/.test(a.tagName) && w.contains(a);
    if (window.innerWidth > 900 || !typing) { w.style.height = ''; return; }
    window.scrollTo(0, 0);
    w.style.height = Math.max(200, vv.height - w.getBoundingClientRect().top) + 'px';
    var m = document.getElementById('chatMessages'); if (m && a.id === 'replyInput') m.scrollTop = m.scrollHeight;
  }
  vv.addEventListener('resize', fit);
  w.addEventListener('focusin', function(){ setTimeout(fit, 250); });
  w.addEventListener('focusout', function(){ setTimeout(fit, 100); });
})();
</script>
</body>
</html>
