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
            $GLOBALS['adminHasAllPerms'] = empty($rows);
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = true; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? true) && !in_array('payment-history', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission payment-history requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/transactions/update_status.php
// POST /api/admin/transactions/update-status
// Body: { table: 'paiement'|'paiement_cv'|'paiements', id: int, statut: 'success'|'pending'|'failed' }
//
// Chaque table de paiement a son propre vocabulaire de statut en base :
//  - paiement      (portfolios)   : success / pending / invalidated
//  - paiement_cv   (CV)           : success / pending / invalidated
//  - paiements     (abonnements)  : succes  / en_attente / echec

ph_header('Content-Type: application/json');

// Tables autorisées et mapping statut normalisé -> statut brut en base
$allowedTables = [
    'paiement'    => ['success' => 'success', 'pending' => 'pending', 'failed' => 'invalidated'],
    'paiement_cv' => ['success' => 'success', 'pending' => 'pending', 'failed' => 'invalidated'],
    'paiements'   => ['success' => 'succes',  'pending' => 'en_attente', 'failed' => 'echec'],
];

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $table  = $input['table'] ?? '';
    $id     = isset($input['id']) ? (int)$input['id'] : 0;
    $statut = $input['statut'] ?? '';

    if (!isset($allowedTables[$table])) {
        ph_status(422);
        echo json_encode(['success' => false, 'message' => 'Table de transaction invalide.']);
        ph_exit();
    }
    if ($id <= 0) {
        ph_status(422);
        echo json_encode(['success' => false, 'message' => 'ID de transaction invalide.']);
        ph_exit();
    }
    if (!isset($allowedTables[$table][$statut])) {
        ph_status(422);
        echo json_encode(['success' => false, 'message' => 'Statut invalide.']);
        ph_exit();
    }

    $rawStatut = $allowedTables[$table][$statut];
    $pdo = getDB();

    // Vérifie que la transaction existe avant de la modifier
    $check = $pdo->prepare("SELECT id FROM `$table` WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Transaction introuvable.']);
        ph_exit();
    }

    $hasUpdatedAt = false;
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'")->fetch();
        $hasUpdatedAt = (bool)$colCheck;
    } catch (Exception $e) {}

    if ($hasUpdatedAt) {
        $stmt = $pdo->prepare("UPDATE `$table` SET statut = ?, updated_at = NOW() WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE `$table` SET statut = ? WHERE id = ?");
    }
    $stmt->execute([$rawStatut, $id]);

    echo json_encode(['success' => true, 'message' => 'Statut de la transaction mis à jour.', 'statut' => $statut]);

} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
