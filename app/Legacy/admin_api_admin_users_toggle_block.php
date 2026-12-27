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

// pages/admin/users/toggle_block.php

ph_header('Content-Type: application/json');

try {
    $pdo = getDB();
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = $input['user_id'] ?? null;
    $isBlocked = $input['is_blocked'] ?? null;
    
    if (!$userId || $isBlocked === null) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
        ph_exit();
    }
    
    if ((int)$userId === (int)$_SESSION['user_id']) {
        ph_status(422); echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas bloquer votre propre compte.']); ph_exit();
    }
    $existe = $pdo->prepare('SELECT 1 FROM users WHERE id = ?'); $existe->execute([(int) $userId]);
    if (!$existe->fetchColumn()) {
        ph_status(404); echo json_encode(['success' => false, 'message' => 'Ce compte n\'existe plus.']); ph_exit();
    }
    adminProtegeCompte((int) $userId);   // le compte d'un administrateur n'est modifiable que par un super-administrateur (D-067)
    $stmt = $pdo->prepare("UPDATE users SET is_blocked = ? WHERE id = ?");
    $result = $stmt->execute([(int)$isBlocked, (int)$userId]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => $isBlocked ? 'Utilisateur bloqué' : 'Utilisateur débloqué'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur mise à jour']);
    }
} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}