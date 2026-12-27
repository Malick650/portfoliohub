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

// pages/admin/subscriptions/update_cv_price.php
// POST /api/admin/subscriptions/update-cv-price
// Met à jour le prix de création de CV sur TOUS les abonnements.

ob_start();
ph_header('Content-Type: application/json; charset=utf-8');

function jsonOutCv(array $data, int $code = 200): void {
    ob_end_clean();
    ph_status($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    ph_exit();
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!is_array($input)) jsonOutCv(['success' => false, 'message' => 'Corps JSON invalide.'], 400);

// « Premier CV / portfolio gratuit » (déplacés depuis Paramètres, 19/12/2026, D-048)
if (isset($input['premiers_gratuits']) && is_array($input['premiers_gratuits'])) {
    try {
        $pdo = getDB();
        foreach (['premier_cv_gratuit', 'premier_portfolio_gratuit'] as $k) {
            if (array_key_exists($k, $input['premiers_gratuits'])) {
                $v = $input['premiers_gratuits'][$k] ? '1' : '0';
                $pdo->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$k, $v, $v]);
            }
        }
        \Illuminate\Support\Facades\Cache::forget('ph.settings');
        jsonOutCv(['success' => true, 'message' => 'Réglage enregistré.']);
    } catch (Exception $e) {
        jsonOutCv(['success' => false, 'message' => phErreur($e)], 500);
    }
}

$prix = isset($input['prix_creation_cv']) ? (float)$input['prix_creation_cv'] : null;

if ($prix === null || $prix < 0) {
    jsonOutCv(['success' => false, 'message' => 'Prix invalide.'], 422);
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE abonnements SET prix_creation_cv = ?");
    $stmt->execute([$prix]);
    jsonOutCv(['success' => true, 'message' => 'Prix CV mis à jour sur tous les abonnements.', 'rows' => $stmt->rowCount()]);
} catch (Exception $e) {
    jsonOutCv(['success' => false, 'message' => phErreur($e)], 500);
}
