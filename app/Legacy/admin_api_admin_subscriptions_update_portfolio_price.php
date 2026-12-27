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

// pages/admin/subscriptions/update_portfolio_price.php
// POST /api/admin/subscriptions/update-portfolio-price
// Met à jour le prix de création de portfolio sur TOUS les abonnements
// (comme pour le prix de création de CV — voir update_cv_price.php).

ob_start();
ph_header('Content-Type: application/json; charset=utf-8');

function jsonOut(array $data, int $code = 200): void {
    ob_end_clean();
    ph_status($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    ph_exit();
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!is_array($input)) {
    jsonOut(['success' => false, 'message' => 'Corps de requête JSON invalide.'], 400);
}

$prix = isset($input['prix_creation_portfolio']) ? (float)$input['prix_creation_portfolio'] : null;

if ($prix === null || $prix < 0) {
    jsonOut(['success' => false, 'message' => 'Le prix de création de portfolio est invalide.'], 422);
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE abonnements SET prix_creation_portfolio = ?");
    $stmt->execute([$prix]);

    jsonOut([
        'success' => true,
        'message' => 'Prix de création de portfolio mis à jour sur tous les abonnements.',
        'rows'    => $stmt->rowCount()
    ]);

} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => phErreur($e)], 500);
}