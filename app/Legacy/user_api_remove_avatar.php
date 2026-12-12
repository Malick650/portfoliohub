<?php

// ============================================================
// pages/utilisateur/parametres/remove_avatar.php
// ============================================================

if (!defined('BASE_PATH')) { ph_status(403); ph_exit(); }

ph_header('Content-Type: application/json');

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();

    $stmt = $pdo->prepare("SELECT avatar_url, auth_method FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']); ph_exit();
    }

    // Ne pas supprimer l'avatar des comptes OAuth (il vient du fournisseur)
    if (in_array($user['auth_method'], ['google', 'facebook'])) {
        echo json_encode(['success' => false, 'message' => 'Impossible de supprimer l\'avatar d\'un compte OAuth.']); ph_exit();
    }

    // Supprimer le fichier local
    if (!empty($user['avatar_url'])) {
        $oldRelative = ltrim(str_replace(BASE_PATH, '', $user['avatar_url']), '/');
        $oldFile     = ph_public_file($oldRelative);
        if (file_exists($oldFile) && strpos($oldFile, 'uploads/avatars/') !== false) {
            @unlink($oldFile);
        }
    }

    $upd = $pdo->prepare("UPDATE users SET avatar_url = NULL, updated_at = NOW() WHERE id = ?");
    $upd->execute([$_SESSION['user_id']]);

    unset($_SESSION['user_avatar']);

    echo json_encode(['success' => true, 'message' => 'Photo de profil supprimée.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
}
