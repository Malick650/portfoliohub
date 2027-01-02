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

// api/admin/subscriptions/get.php
// GET /api/admin/subscriptions      → liste complète
// GET /api/admin/subscriptions/:id  → un seul enregistrement

try {
    $pdo = getDB();

    if (isset($id) && (int)$id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM abonnements WHERE id = ?");
        $stmt->execute([(int)$id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            ph_status(404);
            echo json_encode(['success' => false, 'message' => 'Abonnement introuvable.']);
            ph_exit();
        }
        echo json_encode(['success' => true, 'data' => $plan + ['prix_ecrit' => \App\Support\Paiement\Devises::prix($plan['prix'], $plan['devise'])]]);
    } else {
        $stmt = $pdo->query("SELECT * FROM abonnements ORDER BY prix ASC");
        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => array_map(fn ($p) => $p + ['prix_ecrit' => \App\Support\Paiement\Devises::prix($p['prix'], $p['devise'])], $plans)]);
    }

} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}