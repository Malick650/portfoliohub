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
            $GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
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
    if (!in_array($realMime, $allowed, true) || !\App\Support\ImageSure::fichier($file['tmp_name'])) jsonOut(false, 'Type de fichier non autorise. Utilisez JPG, PNG, WEBP ou GIF.');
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

$r = \App\Services\Diffusion::envoyer($broadcastId, $recipients);   // cadre commun, désinscrits respectés, envoi après la réponse s'ils sont nombreux
jsonOut(true, $r['message'], ['broadcast_id' => $broadcastId, 'sent' => $r['sent'], 'failed' => $r['failed']]);
