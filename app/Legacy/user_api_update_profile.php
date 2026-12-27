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

foreach (['fullname', 'username', 'email', 'phone', 'country', 'current_password'] as $k) {
    if (isset($data[$k]) && !is_string($data[$k])) { echo json_encode(['success' => false, 'message' => 'Données invalides.']); ph_exit(); }
}
$fullname = trim(strip_tags($data['fullname'] ?? ''));
$username = strtolower(trim($data['username'] ?? ''));
$email    = strtolower(trim($data['email'] ?? ''));
$phone    = trim($data['phone']    ?? '');
$country  = trim($data['country']  ?? '');

// Validations
if (empty($fullname)) {
    echo json_encode(['success' => false, 'message' => 'Le nom complet est obligatoire.']); ph_exit();
}
if (strlen($fullname) > 100) {
    echo json_encode(['success' => false, 'message' => 'Le nom complet est trop long (max 100 caractères).']); ph_exit();
}
if (mb_strlen($phone) > 30 || !preg_match('/^[0-9+().\s\-]*$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Numéro de téléphone invalide.']); ph_exit();
}
if (mb_strlen($country) > 100 || $country !== strip_tags($country)) {
    echo json_encode(['success' => false, 'message' => 'Pays invalide.']); ph_exit();
}
if (!preg_match('/^[a-z0-9_\-]{3,20}$/', $username)) {
    echo json_encode(['success' => false, 'message' => 'Nom d\'utilisateur invalide (3-20 caractères : lettres, chiffres, _ ou -).']); ph_exit();
}

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();

    // Récupérer l'utilisateur pour vérifier la méthode d'auth
    $stmtUser = $pdo->prepare("SELECT auth_method, email, password FROM users WHERE id = ? LIMIT 1");
    $stmtUser->execute([$_SESSION['user_id']]);
    $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']); ph_exit();
    }

    $is_oauth = in_array($currentUser['auth_method'], ['google', 'facebook']);

    // Validation email seulement si pas OAuth
    if (!$is_oauth) {
        if (empty($email) || strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']); ph_exit();
        }
        // Vérifier unicité email
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $stmtCheck->execute([$email, $_SESSION['user_id']]);
        if ($stmtCheck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']); ph_exit();
        }
        // Changer d'adresse donne accès au compte : mot de passe exigé, et la nouvelle adresse n'est plus « confirmée » (D-067).
        // Sans cela, on pouvait inscrire l'e-mail d'une autre personne et récupérer son compte Google au moment de sa connexion.
        $emailChange = $email !== strtolower((string) $currentUser['email']);
        if ($emailChange && !password_verify((string) ($data['current_password'] ?? ''), (string) $currentUser['password'])) {
            echo json_encode(['success' => false, 'field' => 'profil_mot_de_passe', 'message' => empty($data['current_password'])
                ? 'Saisissez votre mot de passe pour changer d\'adresse e-mail.' : 'Mot de passe incorrect.']); ph_exit();
        }
    } else {
        $email = $currentUser['email']; // Conserver l'email actuel
        $emailChange = false;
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

    if ($emailChange) {
        // Un code de réinitialisation demandé avec l'ancienne adresse ne sert plus.
        $pdo->prepare("UPDATE users SET email_verified_at = NULL, reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?")->execute([$_SESSION['user_id']]);
        \App\Services\JournalSecurite::noter('email_change', 1);
        \App\Services\Courriel::alerteCompte((string) $currentUser['email'], $fullname, 'L’adresse e-mail de votre compte a été changée');   // à l'ANCIENNE adresse
    }

    // Mettre à jour la session
    $_SESSION['user_name']  = $fullname;
    $_SESSION['user_email'] = $email;

    echo json_encode(['success' => true, 'message' => 'Profil mis à jour avec succès.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur. Veuillez réessayer.']);
}
