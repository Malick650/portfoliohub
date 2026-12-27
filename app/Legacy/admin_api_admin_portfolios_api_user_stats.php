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
    $s1 = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE user_id=?"); $s1->execute([$userId]);
    $cvCount = (int)$s1->fetchColumn();
    $s2 = $pdo->prepare("SELECT COUNT(*) FROM portfolios WHERE user_id=?"); $s2->execute([$userId]);
    $pfCount = (int)$s2->fetchColumn();

    // ── Quotas restants selon le plan de l'utilisateur ─────────
    // nombre_cv_max / nombre_portfolios_max = 0 (ou absent) → illimité
    $cvRemaining = null; $pfRemaining = null; $cvMax = 0; $pfMax = 0;
    $s3 = $pdo->prepare("SELECT a.nombre_cv_max, a.nombre_portfolios_max FROM users u LEFT JOIN abonnements a ON a.id = u.plan WHERE u.id=? LIMIT 1");
    $s3->execute([$userId]);
    $planRow = $s3->fetch(PDO::FETCH_ASSOC);
    if ($planRow) {
        $cvMax = (int)($planRow['nombre_cv_max'] ?? 0);
        $pfMax = (int)($planRow['nombre_portfolios_max'] ?? 0);
        $cvRemaining = $cvMax > 0 ? max(0, $cvMax - $cvCount) : null; // null = illimité
        $pfRemaining = $pfMax > 0 ? max(0, $pfMax - $pfCount) : null;
    }

    echo json_encode([
        'success'=>true,
        'cv_count'=>$cvCount,
        'portfolio_count'=>$pfCount,
        'cv_max'=>$cvMax,
        'portfolio_max'=>$pfMax,
        'cv_remaining'=>$cvRemaining,
        'portfolio_remaining'=>$pfRemaining,
    ]);
} catch(Exception $e) { echo json_encode(['success'=>false,'cv_count'=>0,'portfolio_count'=>0,'cv_remaining'=>null,'portfolio_remaining'=>null]); }
