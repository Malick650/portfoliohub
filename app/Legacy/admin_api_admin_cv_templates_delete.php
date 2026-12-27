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

// DELETE /api/admin/cv_templates/{id}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success'=>false,'message'=>'ID manquant']); ph_exit(); }
try {
    $pdo = getDB();
    // Vérifier si utilisé dans des CV existants
    $check = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE template_id = ?");
    $check->execute([$id]);
    $count = (int)$check->fetchColumn();
    if ($count > 0) {
        echo json_encode(['success'=>false,'message'=>"Ce template est utilisé par {$count} CV(s). Impossible de le supprimer."]);
        ph_exit();
    }
    $sup = $pdo->prepare("DELETE FROM cv_templates WHERE id = ?");
    $sup->execute([$id]);
    echo json_encode($sup->rowCount() ? ['success'=>true] : ['success'=>false,'message'=>'Ce modèle n\'existe plus.']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>phErreur($e)]);
}
