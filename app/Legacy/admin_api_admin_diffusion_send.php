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
 * API : Envoi d'un nouveau message de diffusion
 * POST /api/admin/diffusion/send
 */


require_once base_path('vendor/autoload.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

ph_header('Content-Type: application/json');

function jsonOut(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $extra));
    ph_exit();
}

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) jsonOut(false, 'Non autorise.');

$pdo = getDB();

// ── Récupération des champs ───────────────────────────────────
$title   = trim($_POST['title']   ?? '');
$message = trim($_POST['message'] ?? '');
$userIds = json_decode($_POST['user_ids'] ?? '[]', true);

if (!$title || !$message)         jsonOut(false, 'Titre et message requis.');
if (empty($userIds))              jsonOut(false, 'Aucun destinataire specifie.');

// ── Upload image (optionnel) ──────────────────────────────────
$imagePath = null;
if (!empty($_FILES['image']['tmp_name'])) {
    $file    = $_FILES['image'];
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    $realMime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // type réel du contenu, pas celui déclaré par le navigateur
    if (!in_array($realMime, $allowed, true) || @getimagesize($file['tmp_name']) === false) jsonOut(false, 'Type de fichier non autorise. Utilisez JPG, PNG, WEBP ou GIF.');
    if ($file['size'] > 10 * 1024 * 1024)     jsonOut(false, 'Cette image est trop lourde. Essayez-en une autre.');

    $uploadDir = public_path('uploads/diffusion') . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $ext      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$realMime];
    $filename = 'bc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest     = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) jsonOut(false, 'Erreur lors de l\'upload de l\'image.');
    $imagePath = 'uploads/diffusion/' . $filename;
}

// ── Récupérer le nom de l'appli depuis settings ───────────────
$appName = APP_NAME;
try { $r=$pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch(); if($r) $appName=$r['setting_value']; } catch(Exception $e){}

// ── Sauvegarder le broadcast en BDD ──────────────────────────
try {
    $pdo->prepare("INSERT INTO broadcasts (title,message,image_path,created_by,created_at) VALUES (?,?,?,?,NOW())")
        ->execute([$title, $message, $imagePath, $adminId]);
    $broadcastId = (int)$pdo->lastInsertId();
} catch(Exception $e) {
    jsonOut(false, phErreur($e));
}

// ── Récupérer les emails des destinataires ────────────────────
$validIds  = array_map('intval', $userIds);
$placeholders = implode(',', array_fill(0, count($validIds), '?'));
$users = $pdo->prepare("SELECT id, fullname, email FROM users WHERE id IN ($placeholders) AND is_active=1");
$users->execute($validIds);
$recipients = $users->fetchAll(PDO::FETCH_ASSOC);

if (empty($recipients)) jsonOut(false, 'Aucun destinataire valide trouve.');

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

// ── Construire le corps HTML de l'email ──────────────────────
function buildEmailHtml(string $recipientName, string $subject, string $body, string $appName, ?string $imagePath): string {
    $imgBlock = '';
    if ($imagePath) {
        $imgUrl = APP_URL . '/' . ltrim($imagePath, '/');
        $imgBlock = "<div style='margin:20px 0;text-align:center'><img src='{$imgUrl}' alt='Image' style='max-width:100%;border-radius:10px;'></div>";
    }
    $bodyHtml = nl2br(htmlspecialchars($body));
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;background:#f5f7ff;padding:30px 20px'>
        <div style='background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(67,97,238,.1)'>
            <div style='background:linear-gradient(135deg,#4361ee,#3a0ca3);padding:28px 30px;text-align:center'>
                <h1 style='color:#fff;font-size:22px;margin:0;font-weight:800'>{$appName}</h1>
            </div>
            <div style='padding:30px'>
                <p style='color:#5a6282;font-size:14px;margin-bottom:4px'>Bonjour <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
                <h2 style='color:#1a1f36;font-size:18px;font-weight:800;margin:16px 0 14px'>{$subject}</h2>
                {$imgBlock}
                <div style='color:#5a6282;font-size:14px;line-height:1.7;margin-bottom:20px'>{$bodyHtml}</div>
                <hr style='border:none;border-top:1px solid #eef0f8;margin:24px 0'>
                <p style='color:#9ba3bf;font-size:12px;text-align:center'>Cet email vous a ete envoye par <strong>{$appName}</strong>.</p>
            </div>
        </div>
    </div>";
}

// ── Envoi des emails et enregistrement ───────────────────────
$sent = 0; $failed = 0; $lastError = '';
foreach ($recipients as $user) {
    try {
        $mail = buildMailer();
        if (!empty($imagePath) && file_exists(ph_public_file($imagePath))) {
            $mail->addAttachment(ph_public_file($imagePath), basename($imagePath));
        }
        $mail->addAddress($user['email'], $user['fullname'] ?: '');
        $mail->Subject = $title . ' — ' . $appName;
        $mail->isHTML(true);
        $mail->Body    = buildEmailHtml($user['fullname'] ?: 'Utilisateur', $title, $message, $appName, $imagePath);
        $mail->AltBody = "Bonjour {$user['fullname']},\n\n{$title}\n\n{$message}\n\n— {$appName}";
        $mail->send();

        $pdo->prepare("INSERT IGNORE INTO broadcast_recipients (broadcast_id,user_id,sent_at) VALUES (?,?,NOW())")
            ->execute([$broadcastId, $user['id']]);
        $sent++;
    } catch(Exception $e) {
        $lastError = $e->getMessage();
        $failed++;
    }
}

// Si aucun email envoyé, supprimer le broadcast vide et retourner l'erreur réelle
if ($sent === 0) {
    try { $pdo->prepare("DELETE FROM broadcasts WHERE id=?")->execute([$broadcastId]); } catch(Exception $e2){}
    $errMsg = 'Echec SMTP : ' . ($lastError ?: 'Erreur inconnue. Verifiez MAIL_FROM et MAIL_USERNAME dans config.php.');
    jsonOut(false, $errMsg, ['sent'=>0,'failed'=>$failed]);
}

$msg = "Message envoye a {$sent} destinataire(s).";
if ($failed > 0) $msg .= " ({$failed} echec(s).)";
jsonOut(true, $msg, ['broadcast_id'=>$broadcastId,'sent'=>$sent,'failed'=>$failed]);
