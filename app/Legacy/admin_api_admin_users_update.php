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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('users', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission users requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/users/update.php

try {
    $pdo = getDB();
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['user_id'])) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'ID manquant']);
        ph_exit();
    }
    
    $userId = (int) $input['user_id'];
    adminProtegeCompte((int) $userId);   // le compte d'un administrateur n'est modifiable que par un super-administrateur (D-067)
    // Validation côté serveur (ajoutée à la migration Laravel)
    if (isset($input['email']) && (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 191)) {
        ph_status(422); echo json_encode(['success' => false, 'message' => 'Adresse email invalide']); ph_exit();
    }
    if (isset($input['fullname']) && (trim((string)$input['fullname']) === '' || preg_match('/[<>]/', (string)$input['fullname']) || mb_strlen((string)$input['fullname']) > 100)) {
        ph_status(422); echo json_encode(['success' => false, 'message' => 'Nom invalide']); ph_exit();
    }
    if (isset($input['plan'])) {
        $pc = $pdo->prepare('SELECT COUNT(*) FROM abonnements WHERE id = ?'); $pc->execute([(int)$input['plan']]);
        if (!$pc->fetchColumn()) { ph_status(422); echo json_encode(['success' => false, 'message' => 'Abonnement inconnu']); ph_exit(); }
        $input['plan'] = (int)$input['plan'];
    }
    $allowedFields = ['fullname', 'email', 'phone', 'country', 'plan'];
    $updateData = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updateData[] = "$field = ?";
            $params[] = is_scalar($input[$field]) ? $input[$field] : '';
        }
    }
    if (isset($input['email'])) {
        // Adresse changée : elle n'est plus confirmée (pas de rattachement Google automatique).
        array_unshift($updateData, 'email_verified_at = IF(email = ?, email_verified_at, NULL)');
        array_unshift($params, $input['email']);
    }
    
    if (empty($updateData)) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'Aucun champ à mettre à jour']);
        ph_exit();
    }
    
    $params[] = $userId;
    $query = "UPDATE users SET " . implode(', ', $updateData) . " WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    if (isset($input['plan'])) {
        \App\Services\Payment\IntegritePaiements::scellerFormule((int) $userId);   // D-075
        \App\Services\JournalSecurite::noter('formule_offerte', 1, 'Formule n° ' . $input['plan'] . ' donnée au compte n° ' . (int) $userId);
    }
    
    echo json_encode(['success' => true, 'message' => 'Utilisateur mis à jour']);
    
} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}