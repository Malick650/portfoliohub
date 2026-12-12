<?php

// ============================================================
// pages/utilisateur/parametres/upload_avatar.php
// ============================================================

if (!defined('BASE_PATH')) { ph_status(403); ph_exit(); }

ph_header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    ph_status(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié.']); ph_exit();
}

if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Aucun fichier reçu ou erreur d\'upload.']); ph_exit();
}

$file     = $_FILES['avatar'];
$maxSize  = 2 * 1024 * 1024; // 2 Mo
$allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Le fichier dépasse la taille maximale autorisée (2 Mo).']); ph_exit();
}

// Vérification MIME réelle
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);
if (!in_array($mimeType, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Format non autorisé. Utilisez JPG, PNG, GIF ou WEBP.']); ph_exit();
}

$ext      = match($mimeType) {
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
    default      => 'jpg'
};

$uploadDir = public_path('uploads/avatars') . '/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
$destPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    echo json_encode(['success' => false, 'message' => 'Impossible de sauvegarder le fichier.']); ph_exit();
}

$avatarUrl = BASE_PATH . '/uploads/avatars/' . $filename;

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();

    // Supprimer l'ancien avatar si ce n'est pas un avatar OAuth
    $stmtOld = $pdo->prepare("SELECT avatar_url, auth_method FROM users WHERE id = ? LIMIT 1");
    $stmtOld->execute([$_SESSION['user_id']]);
    $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

    // Supprimer l'ancien fichier local si existant
    if ($oldData && !empty($oldData['avatar_url'])) {
        $oldRelative = ltrim(str_replace(BASE_PATH, '', $oldData['avatar_url']), '/');
        $oldFile     = ph_public_file($oldRelative);
        if (file_exists($oldFile) && strpos($oldFile, 'uploads/avatars/') !== false) {
            @unlink($oldFile);
        }
    }

    $stmt = $pdo->prepare("UPDATE users SET avatar_url = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$avatarUrl, $_SESSION['user_id']]);

    $_SESSION['user_avatar'] = $avatarUrl;

    echo json_encode(['success' => true, 'avatar_url' => $avatarUrl, 'message' => 'Photo de profil mise à jour.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour en base.']);
}
