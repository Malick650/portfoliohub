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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('dashboard', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission dashboard requise', 'code'=>403]); ph_exit();
    }
});

// api/admin/notifications/count — Badge polling

ph_header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['total'=>0,'support'=>0,'payments'=>0]); ph_exit(); }
try {
    $pdo = getDB();

    // Créer les tables si elles n'existent pas
    /* DDL gere par les migrations */
    /* DDL gere par les migrations */

    // Compter les messages support non lus
    $support = (int)$pdo->query("SELECT COUNT(*) FROM support_messages WHERE sender='user' AND is_read=0")->fetchColumn();

    // Pastille « Support » : une discussion compte pour 1, quel que soit son nombre de messages
    $conversations = (int)$pdo->query("SELECT COUNT(DISTINCT sm.user_id) FROM support_messages sm JOIN users u ON u.id=sm.user_id WHERE sm.sender='user' AND sm.is_read=0")->fetchColumn();

    // Compter les notifications de paiement non lues (nouvelle table fiable)
    $payments = (int)$pdo->query("SELECT COUNT(*) FROM admin_payment_notifications WHERE is_read=0")->fetchColumn();

    echo json_encode(['total'=>$support+$payments,'support'=>$conversations,'payments'=>$payments,'dernier'=>\App\Support\Paiement\PaiementNotifs::dernierAdmin()]);
} catch(Exception $e) { echo json_encode(['total'=>0,'support'=>0,'payments'=>0]); }
