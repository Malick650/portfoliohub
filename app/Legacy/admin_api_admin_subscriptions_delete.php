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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('subscriptions', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission subscriptions requise', 'code'=>403]); ph_exit();
    }
});

// api/admin/subscriptions/delete.php
// POST /api/admin/subscriptions/delete

$input = json_decode(file_get_contents('php://input'), true);
$id    = isset($input['id']) ? (int)$input['id'] : 0;

if ($id <= 0) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT id FROM abonnements WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Abonnement introuvable.']);
        ph_exit();
    }

    $stmt = $pdo->prepare("DELETE FROM abonnements WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true, 'message' => 'Abonnement supprimé avec succès.']);

} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}