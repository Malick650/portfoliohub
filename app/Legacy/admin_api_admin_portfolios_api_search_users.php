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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('portfolios', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission portfolios requise', 'code'=>403]); ph_exit();
    }
});

// ============================================================
// GET /api/admin/portfolios/search-users?q=...
// Recherche d'utilisateurs (non administrateurs, actifs) pour l'affectation
// d'un portfolio / CV à une autre personne.
// ============================================================

ph_header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
$exclude = (int)($_GET['exclude'] ?? 0);
try {
    $pdo = getDB();
    $sql = "SELECT id, fullname, email, avatar_url FROM users WHERE role != 0 AND is_active = 1 AND COALESCE(is_guest, 0) = 0";
    $params = [];
    if ($exclude > 0) { $sql .= " AND id != ?"; $params[] = $exclude; }
    if ($q !== '') {
        // Échappe les jokers LIKE saisis par l'utilisateur
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $sql .= " AND (fullname LIKE ? OR email LIKE ?)";
        $params[] = $like; $params[] = $like;
    }
    $sql .= " ORDER BY fullname ASC LIMIT 15";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    echo json_encode(['success' => true, 'users' => $st->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Exception $e) {
    error_log('[admin search-users] ' . $e->getMessage());
    echo json_encode(['success' => false, 'users' => []]);
}
