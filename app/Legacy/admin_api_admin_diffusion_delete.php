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
 * API : Suppression d'un message de diffusion
 * POST /api/admin/diffusion/delete
 */

ph_header('Content-Type: application/json');

function jsonOut(bool $ok, string $msg): void {
    echo json_encode(['success'=>$ok,'message'=>$msg]); ph_exit();
}

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) jsonOut(false, 'Non autorise.');

$broadcastId = (int)($_POST['broadcast_id'] ?? 0);
if (!$broadcastId) jsonOut(false, 'ID invalide.');

try {
    $pdo = getDB();

    // Récupérer le chemin de l'image pour la supprimer
    $r = $pdo->prepare("SELECT image_path FROM broadcasts WHERE id=? LIMIT 1");
    $r->execute([$broadcastId]);
    $bc = $r->fetch(PDO::FETCH_ASSOC);
    if (!$bc) jsonOut(false, 'Message introuvable.');

    // Supprimer les destinataires puis le broadcast (FK CASCADE le fait aussi si configuré)
    $pdo->prepare("DELETE FROM broadcast_recipients WHERE broadcast_id=?")->execute([$broadcastId]);
    $pdo->prepare("DELETE FROM broadcasts WHERE id=?")->execute([$broadcastId]);

    // Supprimer l'image associée si elle existe
    if ($bc['image_path']) {
        $imgFile = ph_public_file($bc['image_path']);
        if (file_exists($imgFile)) @unlink($imgFile);
    }

    jsonOut(true, 'Message supprime avec succes.');
} catch(Exception $e) {
    jsonOut(false, phErreur($e));
}
