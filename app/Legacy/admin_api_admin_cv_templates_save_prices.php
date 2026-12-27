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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('templates', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission templates requise', 'code'=>403]); ph_exit();
    }
});

// POST /api/admin/cv-prices — Sauvegarde les prix de création de CV par abonnement

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$prices = $data['prices'] ?? [];

if (empty($prices) || !is_array($prices)) {
    echo json_encode(['success'=>false,'message'=>'Données de prix invalides']); ph_exit();
}
foreach ($prices as $aboId => $prix) {
    if (!ctype_digit((string)$aboId) || !is_scalar($prix) || is_bool($prix) || !is_numeric($prix) || $prix < 0 || $prix > 100000000) {
        ph_status(422); echo json_encode(['success'=>false,'message'=>'Chaque prix doit être un nombre positif.']); ph_exit();
    }
}
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE abonnements SET prix_creation_cv = ? WHERE id = ?");
    foreach ($prices as $aboId => $prix) {
        $stmt->execute([(float)$prix, (int)$aboId]);
    }
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>phErreur($e)]);
}
