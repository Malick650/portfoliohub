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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('diffusion', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission diffusion requise', 'code'=>403]); ph_exit();
    }
});

/**
 * API : Liste des destinataires d'un broadcast
 * GET /api/admin/diffusion/recipients?id=X
 */

ph_header('Content-Type: application/json');

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) { echo json_encode(['success'=>false,'message'=>'Non autorise.']); ph_exit(); }

$broadcastId = (int)($_GET['id'] ?? 0);
if (!$broadcastId) { echo json_encode(['success'=>false,'message'=>'ID invalide.']); ph_exit(); }

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT u.fullname, u.email, br.sent_at
        FROM broadcast_recipients br
        JOIN users u ON u.id = br.user_id
        WHERE br.broadcast_id = ?
        ORDER BY br.sent_at DESC
    ");
    $stmt->execute([$broadcastId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $recipients = array_map(function($r) {
        return [
            'fullname' => $r['fullname'] ?: '—',
            'email'    => $r['email'],
            'initial'  => mb_strtoupper(mb_substr($r['fullname'] ?: $r['email'], 0, 1)),
            'sent_at'  => \App\Support\Heure::date('d/m/Y H:i', strtotime($r['sent_at'])),
        ];
    }, $rows);

    echo json_encode(['success'=>true, 'recipients'=>$recipients, 'count'=>count($recipients)]);
} catch(Exception $e) {
    echo json_encode(['success'=>false, 'message'=>phErreur($e)]);
}
