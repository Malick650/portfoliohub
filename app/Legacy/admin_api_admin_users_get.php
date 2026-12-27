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

// pages/admin/users/get.php

ph_header('Content-Type: application/json');

try {
    $pdo = getDB();
    $userId = $_GET['id'] ?? null;
    // Jamais d'empreinte de mot de passe, de jeton ni de code de réinitialisation dans une réponse (D-067).
    $sansSecrets = fn (array $u) => array_diff_key($u, array_flip(['password', 'remember_token', 'reset_token', 'reset_token_expires_at', 'admin_temp_password', 'google_id', 'facebook_id', 'super_admin']));

    if ($userId) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            ph_status(404);
            echo json_encode(['success' => false, 'message' => 'Utilisateur non trouvé']);
            ph_exit();
        }
        
        echo json_encode(['success' => true, 'data' => $sansSecrets($user)]);
    } else {
        $stmt = $pdo->query("SELECT * FROM users WHERE COALESCE(is_guest, 0) = 0 ORDER BY created_at DESC LIMIT 100");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => array_map($sansSecrets, $users)]);
    }
} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}