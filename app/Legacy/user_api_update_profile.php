<?php

// ============================================================
// pages/utilisateur/parametres/update_profile.php
// ============================================================

if (!defined('BASE_PATH')) { ph_status(403); ph_exit(); }

ph_header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']); ph_exit();
}

$fullname = trim($data['fullname'] ?? '');
$username = strtolower(trim($data['username'] ?? ''));
$email    = trim($data['email']    ?? '');
$phone    = trim($data['phone']    ?? '');
$country  = trim($data['country']  ?? '');

// Validations
if (empty($fullname)) {
    echo json_encode(['success' => false, 'message' => 'Le nom complet est obligatoire.']); ph_exit();
}
if (strlen($fullname) > 100) {
    echo json_encode(['success' => false, 'message' => 'Le nom complet est trop long (max 100 caractères).']); ph_exit();
}
if (!preg_match('/^[a-z0-9_\-]{3,20}$/', $username)) {
    echo json_encode(['success' => false, 'message' => 'Nom d\'utilisateur invalide (3-20 caractères : lettres, chiffres, _ ou -).']); ph_exit();
}

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();

    // Récupérer l'utilisateur pour vérifier la méthode d'auth
    $stmtUser = $pdo->prepare("SELECT auth_method, email FROM users WHERE id = ? LIMIT 1");
    $stmtUser->execute([$_SESSION['user_id']]);
    $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']); ph_exit();
    }

    $is_oauth = in_array($currentUser['auth_method'], ['google', 'facebook']);

    // Validation email seulement si pas OAuth
    if (!$is_oauth) {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']); ph_exit();
        }
        // Vérifier unicité email
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $stmtCheck->execute([$email, $_SESSION['user_id']]);
        if ($stmtCheck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']); ph_exit();
        }
    } else {
        $email = $currentUser['email']; // Conserver l'email actuel
    }

    // Vérifier unicité username
    $stmtCheck2 = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
    $stmtCheck2->execute([$username, $_SESSION['user_id']]);
    if ($stmtCheck2->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ce nom d\'utilisateur est déjà utilisé.']); ph_exit();
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET fullname = ?, username = ?, email = ?, phone = ?, country = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([
        $fullname,
        $username,
        $email,
        $phone ?: null,
        $country ?: null,
        $_SESSION['user_id']
    ]);

    // Mettre à jour la session
    $_SESSION['user_name']  = $fullname;
    $_SESSION['user_email'] = $email;

    echo json_encode(['success' => true, 'message' => 'Profil mis à jour avec succès.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur. Veuillez réessayer.']);
}
