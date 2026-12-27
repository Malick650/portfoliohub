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

ph_header('Content-Type: application/json');
$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) { echo json_encode(['success'=>false]); ph_exit(); }
try {
    $pdo = getDB();
    $cvs = $pdo->prepare("SELECT id,slug,prenom,nom,titre_poste,photo_path,est_publie,created_at,COALESCE(nb_modifications,0) AS nb_modifications FROM cv WHERE user_id=? ORDER BY created_at DESC");
    $cvs->execute([$userId]); $cvs = $cvs->fetchAll(PDO::FETCH_ASSOC);
    $pfs = $pdo->prepare("SELECT p.id,p.slug,p.prenom,p.nom,p.titre,p.photo_path,p.est_publie,p.created_at,t.nom AS template_nom FROM portfolios p LEFT JOIN templates t ON t.id=p.template_id WHERE p.user_id=? ORDER BY p.created_at DESC");
    $pfs->execute([$userId]); $pfs = $pfs->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'cvs'=>$cvs,'portfolios'=>$pfs]);
} catch(Exception $e) { echo json_encode(['success'=>false,'cvs'=>[],'portfolios'=>[]]); }
