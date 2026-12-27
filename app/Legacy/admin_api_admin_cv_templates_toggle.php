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

// POST /api/admin/cv_templates/{id}/toggle

$id   = (int)($_GET['id'] ?? 0);
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$active = isset($data['is_active']) ? (int)$data['is_active'] : 0;
if (!$id) { echo json_encode(['success'=>false,'message'=>'ID manquant']); ph_exit(); }
try {
    $pdo = getDB();
    $existe = $pdo->prepare("SELECT 1 FROM cv_templates WHERE id = ?");
    $existe->execute([$id]);
    if (!$existe->fetchColumn()) { echo json_encode(['success'=>false,'message'=>'Ce modèle n\'existe plus.']); ph_exit(); }

    // Empêcher la désactivation d'un template encore utilisé par des CV
    if ($active === 0) {
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE template_id = ?");
        $stmtCount->execute([$id]);
        $nbCvUtilisant = (int)$stmtCount->fetchColumn();
        if ($nbCvUtilisant > 0) {
            $tplNom = '';
            try {
                $stmtTpl = $pdo->prepare("SELECT nom FROM cv_templates WHERE id = ?");
                $stmtTpl->execute([$id]);
                $tplNom = (string)($stmtTpl->fetchColumn() ?: '');
            } catch (Exception $e) {}
            $msg = $tplNom
                ? "Impossible de désactiver le template « {$tplNom} » : il est actuellement utilisé par {$nbCvUtilisant} CV. Les utilisateurs concernés doivent d'abord changer de template avant de pouvoir le désactiver."
                : "Impossible de désactiver ce template : il est actuellement utilisé par {$nbCvUtilisant} CV.";
            echo json_encode(['success' => false, 'message' => $msg, 'in_use' => true, 'usage_count' => $nbCvUtilisant]);
            ph_exit();
        }
    }

    $pdo->prepare("UPDATE cv_templates SET is_active = ? WHERE id = ?")->execute([$active, $id]);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>phErreur($e)]);
}
