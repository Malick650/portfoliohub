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
$maxSize  = 10 * 1024 * 1024; // photo déjà allégée sur l'appareil (public/js/ph-photo.js)
$allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Cette photo est trop lourde. Essayez-en une autre.']); ph_exit();
}

// Vérification MIME réelle
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);
if (!in_array($mimeType, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Format non autorisé. Utilisez JPG, PNG, GIF ou WEBP.']); ph_exit();
}
// D-060 : l'image doit se décoder réellement (pas seulement commencer comme une image) ; dimensions plafonnées.
$dim = @getimagesize($file['tmp_name']);
if ($dim === false || ($dim[0] ?? 0) < 1 || ($dim[1] ?? 0) < 1 || $dim[0] * $dim[1] > 40000000) {
    echo json_encode(['success' => false, 'message' => 'Image illisible ou trop grande. Utilisez une vraie photo JPG, PNG, GIF ou WEBP.']); ph_exit();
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

// D-060 : image réencodée par GD quand c'est possible (tout contenu caché après l'image est supprimé).
$reencode = false;
if (function_exists('imagecreatefromstring') && ($src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']))) !== false) {
    $reencode = match ($ext) {
        'png'  => @imagepng($src, $destPath, 6),
        'gif'  => @imagegif($src, $destPath),
        'webp' => function_exists('imagewebp') ? @imagewebp($src, $destPath, 85) : false,
        default => @imagejpeg($src, $destPath, 88),
    };
    imagedestroy($src);
}
if (!$reencode) {
    if (!function_exists('imagecreatefromstring')) {
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode(['success' => false, 'message' => 'Impossible de sauvegarder le fichier.']); ph_exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Image illisible. Utilisez une vraie photo JPG, PNG, GIF ou WEBP.']); ph_exit();
    }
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
