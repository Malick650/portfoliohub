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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('payment-methods', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission payment-methods requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/payment_methods/get.php
// GET /api/admin/payment-methods      → liste complète
// GET /api/admin/payment_methods/:id  → un enregistrement

try {
    $pdo = getDB();

    if (isset($id) && (int)$id > 0) {
        // Retourne un seul moyen (sans les clés secrètes)
        $stmt = $pdo->prepare("SELECT id, nom, mode, active, created_at FROM moyens_paiements WHERE id = ?");
        $stmt->execute([(int)$id]);
        $method = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$method) {
            ph_status(404);
            echo json_encode(['success' => false, 'message' => 'Moyen de paiement introuvable.']);
            ph_exit();
        }
        echo json_encode(['success' => true, 'data' => $method]);
    } else {
        $stmt = $pdo->query("SELECT id, nom, mode, active, created_at FROM moyens_paiements ORDER BY created_at DESC");
        $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $methods]);
    }

} catch (Exception $e) {
    error_log('[payment_methods/get] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}