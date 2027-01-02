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

// pages/admin/payment_methods/delete.php
// POST /api/admin/payment_methods/delete


$input = json_decode(file_get_contents('php://input'), true);
$id    = isset($input['id']) ? (int)$input['id'] : 0;
requireCsrfToken($input['csrf_token'] ?? null);

if ($id <= 0) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT id, active FROM moyens_paiements WHERE id = ?");
    $check->execute([$id]);
    $ligne = $check->fetch(PDO::FETCH_ASSOC);
    if ($ligne && (int) $ligne['active'] === 1) {   // sa clé sert encore à confirmer les paiements en cours (D-146)
        ph_status(409);
        echo json_encode(['success' => false, 'message' => 'C’est cette passerelle qui encaisse. Choisissez-en d’abord une autre, puis supprimez-la.']);
        ph_exit();
    }
    if (!$ligne) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Moyen de paiement introuvable.']);
        ph_exit();
    }

    $stmt = $pdo->prepare("DELETE FROM moyens_paiements WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true, 'message' => 'Moyen de paiement supprimé avec succès.']);

} catch (Exception $e) {
    error_log('[payment_methods/delete] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}