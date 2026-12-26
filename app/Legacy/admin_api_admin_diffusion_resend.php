<?php
// ── Garde sécurité permission ────────────────────────────────
call_user_func(function() {

    if (!isset($_SESSION['user_id'])) {
        ph_header('Content-Type: application/json'); ph_status(401);
        echo json_encode(['error'=>'Non authentifie']); ph_exit();
    }
    if (!isset($GLOBALS['adminPermissionsLoaded'])) {
        try {
            if (!function_exists('getDB')) require_once __DIR__ . '/../../../config/database.php';
            $pdo_ = getDB();
            $ps = $pdo_->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
            $ps->execute([(int)$_SESSION['user_id']]);
            $rows = $ps->fetchAll(PDO::FETCH_COLUMN);
            $GLOBALS['adminHasAllPerms'] = empty($rows);
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = false; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('diffusion', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission diffusion requise', 'code'=>403]); ph_exit();
    }
});

/**
 * API : Renvoi d'un message de diffusion existant
 * POST /api/admin/diffusion/resend
 *
 * option = 'same' → renvoyer aux mêmes personnes (pas de nouvelle ligne broadcasts)
 * option = 'new'  → nouveaux destinataires → nouvelle ligne broadcasts
 */


require_once base_path('vendor/autoload.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

ph_header('Content-Type: application/json');

function jsonOut(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $extra));
    ph_exit();
}

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) jsonOut(false, 'Non autorise.');

$pdo         = getDB();
$broadcastId = (int)($_POST['broadcast_id'] ?? 0);
$option      = $_POST['option'] ?? 'same'; // 'same' | 'new'
$newUserIds  = !empty($_POST['user_ids']) ? json_decode($_POST['user_ids'], true) : null;

if (!$broadcastId) jsonOut(false, 'ID de message invalide.');

// ── Charger le broadcast ──────────────────────────────────────
$bc = $pdo->prepare("SELECT * FROM broadcasts WHERE id=? LIMIT 1");
$bc->execute([$broadcastId]);
$broadcast = $bc->fetch(PDO::FETCH_ASSOC);
if (!$broadcast) jsonOut(false, 'Message introuvable.');

// ── Récupérer le nom de l'appli ───────────────────────────────
$appName = APP_NAME;
try { $r=$pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch(); if($r) $appName=$r['setting_value']; } catch(Exception $e){}

// ── Déterminer les destinataires ──────────────────────────────
if ($option === 'same') {
    // Mêmes que lors du premier envoi
    $rs = $pdo->prepare("SELECT u.id, u.fullname, u.email FROM broadcast_recipients br JOIN users u ON u.id=br.user_id WHERE br.broadcast_id=? AND u.is_active=1");
    $rs->execute([$broadcastId]);
    $recipients = $rs->fetchAll(PDO::FETCH_ASSOC);
    $targetBroadcastId = $broadcastId; // Pas de nouvelle ligne
} else {
    // Nouveaux destinataires → créer un nouveau broadcast
    if (empty($newUserIds)) jsonOut(false, 'Aucun destinataire specifie.');
    $validIds  = array_map('intval', $newUserIds);
    $placeholders = implode(',', array_fill(0, count($validIds), '?'));
    $rs = $pdo->prepare("SELECT id, fullname, email FROM users WHERE id IN ($placeholders) AND is_active=1");
    $rs->execute($validIds);
    $recipients = $rs->fetchAll(PDO::FETCH_ASSOC);

    // Vérifier si mêmes personnes (dans ce cas, pas de création)
    $oldIds = $pdo->prepare("SELECT user_id FROM broadcast_recipients WHERE broadcast_id=? ORDER BY user_id");
    $oldIds->execute([$broadcastId]);
    $oldList = array_map('intval', $oldIds->fetchAll(PDO::FETCH_COLUMN));
    $newList = array_map('intval', array_column($recipients,'id'));
    sort($oldList); sort($newList);

    if ($oldList === $newList) {
        // Même liste → même broadcast, pas de nouvelle ligne
        $targetBroadcastId = $broadcastId;
    } else {
        // Différent → nouvelle ligne
        $pdo->prepare("INSERT INTO broadcasts (title,message,image_path,created_by,created_at) VALUES (?,?,?,?,NOW())")
            ->execute([$broadcast['title'], $broadcast['message'], $broadcast['image_path'], $adminId]);
        $targetBroadcastId = (int)$pdo->lastInsertId();
    }
}

if (empty($recipients)) jsonOut(false, 'Aucun destinataire valide.');

// ── Configurer PHPMailer ──────────────────────────────────────
function buildMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    return $mail;
}

function buildEmailHtml(string $name, string $subject, string $body, string $appName, ?string $imgPath): string {
    $imgBlock = '';
    if ($imgPath) {
        $u = APP_URL . '/' . ltrim($imgPath,'/');
        $imgBlock = "<div style='margin:20px 0;text-align:center'><img src='{$u}' alt='' style='max-width:100%;border-radius:10px'></div>";
    }
    $bHtml = nl2br(htmlspecialchars($body));
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#f5f7ff;padding:30px 20px'>
        <div style='background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(67,97,238,.1)'>
            <div style='background:linear-gradient(135deg,#4361ee,#3a0ca3);padding:28px 30px;text-align:center'>
                <h1 style='color:#fff;font-size:22px;margin:0;font-weight:800'>{$appName}</h1>
            </div>
            <div style='padding:30px'>
                <p style='color:#5a6282;font-size:14px;margin-bottom:4px'>Bonjour <strong>" . htmlspecialchars($name) . "</strong>,</p>
                <h2 style='color:#1a1f36;font-size:18px;font-weight:800;margin:16px 0 14px'>" . htmlspecialchars($subject) . "</h2>
                {$imgBlock}
                <div style='color:#5a6282;font-size:14px;line-height:1.7'>{$bHtml}</div>
                <hr style='border:none;border-top:1px solid #eef0f8;margin:24px 0'>
                <p style='color:#9ba3bf;font-size:12px;text-align:center'>Cet email vous a ete envoye par <strong>{$appName}</strong>.</p>
            </div>
        </div>
    </div>";
}

// ── Envoi ─────────────────────────────────────────────────────
$sent = 0; $failed = 0; $lastError = '';
$imagePath = $broadcast['image_path'];

foreach ($recipients as $user) {
    try {
        $mail = buildMailer();
        if ($imagePath && file_exists(ph_public_file($imagePath))) {
            $mail->addAttachment(ph_public_file($imagePath), basename($imagePath));
        }
        $mail->addAddress($user['email'], $user['fullname'] ?: '');
        $mail->Subject = $broadcast['title'] . ' — ' . $appName;
        $mail->isHTML(true);
        $mail->Body    = buildEmailHtml($user['fullname']?:'Utilisateur', $broadcast['title'], $broadcast['message'], $appName, $imagePath);
        $mail->AltBody = "Bonjour {$user['fullname']},\n\n{$broadcast['title']}\n\n{$broadcast['message']}\n\n— {$appName}";
        $mail->send();

        $pdo->prepare("INSERT INTO broadcast_recipients (broadcast_id,user_id,sent_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE sent_at=NOW()")
            ->execute([$targetBroadcastId, $user['id']]);
        $sent++;
    } catch(Exception $e) {
        $lastError = $e->getMessage();
        $failed++;
    }
}

if ($sent === 0) {
    $errMsg = 'Echec SMTP : ' . ($lastError ?: 'Erreur inconnue. Verifiez MAIL_FROM et MAIL_USERNAME dans config.php.');
    jsonOut(false, $errMsg, ['sent'=>0,'failed'=>$failed]);
}

$msg = "Message renvoye a {$sent} destinataire(s).";
if ($failed > 0) $msg .= " ({$failed} echec(s).)";
jsonOut(true, $msg, ['sent'=>$sent,'failed'=>$failed,'broadcast_id'=>$targetBroadcastId]);
