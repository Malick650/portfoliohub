<?php

// ============================================================
// pages/utilisateur/parametres/update_password.php
// ============================================================

if (!defined('BASE_PATH')) { ph_status(403); ph_exit(); }

ph_header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (is_array($data)) $data = array_filter($data, 'is_string');

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']); ph_exit();
}

$current = trim($data['current_password'] ?? '');
$newPw   = trim($data['new_password']     ?? '');
$confirm = trim($data['confirm_password'] ?? '');

if (empty($current) || empty($newPw) || empty($confirm)) {
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']); ph_exit();
}
if (mb_strlen($newPw) < 10 || strlen($newPw) > 255 || !preg_match('/\pL/u', $newPw) || !preg_match('/\pN/u', $newPw)) {   // même règle qu'à l'inscription
    echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 10 caractères, avec des lettres et des chiffres.']); ph_exit();
}
if ($newPw !== $confirm) {
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas.']); ph_exit();
}

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();

    $stmt = $pdo->prepare("SELECT password, auth_method FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']); ph_exit();
    }

    // Bloquer les comptes OAuth
    if (in_array($user['auth_method'], ['google', 'facebook'])) {
        echo json_encode(['success' => false, 'message' => 'Impossible de changer le mot de passe d\'un compte OAuth.']); ph_exit();
    }

    // Vérifier mot de passe actuel
    if (!password_verify($current, $user['password'])) {
        echo json_encode(['success' => false, 'field' => 'current_password', 'message' => 'Mot de passe actuel incorrect.']); ph_exit();
    }

    // Refuser si identique à l'ancien
    if (password_verify($newPw, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit être différent de l\'actuel.']); ph_exit();
    }

    $hash = password_hash($newPw, PASSWORD_DEFAULT);
    $upd  = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $upd->execute([$hash, $_SESSION['user_id']]);
    motDePasseChange((int) $_SESSION['user_id']);   // les autres appareils connectés sont déconnectés

    echo json_encode(['success' => true, 'message' => 'Mot de passe mis à jour avec succès.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur. Veuillez réessayer.']);
}
