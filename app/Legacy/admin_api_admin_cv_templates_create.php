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

// POST /api/admin/cv-templates

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$nom       = trim($data['nom'] ?? '');
$slug      = trim($data['slug'] ?? '');
$filePath  = trim($data['file_path'] ?? '');
$desc      = trim($data['description'] ?? '');
$prevImg   = trim($data['preview_img'] ?? '');
$aboId     = !empty($data['abonnement_id']) ? (int)$data['abonnement_id'] : null;
$isActive  = isset($data['is_active']) ? (int)$data['is_active'] : 1;

if (!$nom || !$slug || !$filePath) {
    echo json_encode(['success'=>false,'message'=>'Nom, slug et file_path sont obligatoires']); ph_exit();
}
try {
    $pdo = getDB();
    // Vérifier unicité du slug
    $check = $pdo->prepare("SELECT id FROM cv_templates WHERE slug = ?");
    $check->execute([$slug]);
    if ($check->fetch()) { echo json_encode(['success'=>false,'message'=>'Ce slug existe déjà']); ph_exit(); }

    $stmt = $pdo->prepare("INSERT INTO cv_templates (nom, slug, file_path, description, preview_img, abonnement_id, is_active) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$nom, $slug, $filePath, $desc ?: null, $prevImg ?: null, $aboId, $isActive]);
    echo json_encode(['success'=>true,'id'=>(int)$pdo->lastInsertId()]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>phErreur($e)]);
}
