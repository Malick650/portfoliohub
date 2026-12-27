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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('users', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission users requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/users/activate_plan.php
// Permet à un administrateur d'activer manuellement un abonnement pour un
// utilisateur, sans passer par le paiement (offert, geste commercial, etc.).
// Reprend la même logique que l'activation d'un plan gratuit côté utilisateur
// (pages/utilisateur/paiement.php) pour le calcul de la date de fin :
// plan_end_date = NOW() + duree_jours (NULL si le plan est illimité dans le temps).

ph_header('Content-Type: application/json');

try {
    $pdo = getDB();
    $input = json_decode(file_get_contents('php://input'), true);

    $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;
    $planId = isset($input['plan_id']) ? (int)$input['plan_id'] : 0;

    if (!$userId || !$planId) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
        ph_exit();
    }

    $stmtChk = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $stmtChk->execute([$userId]);
    if (!$stmtChk->fetch()) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
        ph_exit();
    }

    $stmtPlan = $pdo->prepare("SELECT * FROM abonnements WHERE id = ? LIMIT 1");
    $stmtPlan->execute([$planId]);
    $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
    if (!$plan) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Abonnement introuvable']);
        ph_exit();
    }

    $dureeJours  = !empty($plan['duree_jours']) ? (int)$plan['duree_jours'] : null;
    $planEndDate = $dureeJours ? date('Y-m-d H:i:s', strtotime("+{$dureeJours} days")) : null;

    $pdo->prepare("UPDATE users SET plan = ?, plan_end_date = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$planId, $planEndDate, $userId]);
    \App\Services\Payment\IntegritePaiements::scellerFormule($userId);
    \App\Services\JournalSecurite::noter('formule_offerte', 1, 'Formule n° ' . $planId . ' activée pour le compte n° ' . $userId);

    echo json_encode([
        'success'   => true,
        'message'   => 'Plan "' . $plan['nom'] . '" activé pour cet utilisateur',
        'plan_id'   => $planId,
        'plan_nom'  => $plan['nom'],
        'plan_end_date' => $planEndDate,
    ]);
} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}
