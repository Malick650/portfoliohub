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
 * API : Renvoi d'un message de diffusion existant
 * POST /api/admin/diffusion/resend
 *
 * option = 'same' → renvoyer aux mêmes personnes (pas de nouvelle ligne broadcasts)
 * option = 'new'  → nouveaux destinataires → nouvelle ligne broadcasts
 */




ph_header('Content-Type: application/json');

function jsonOut(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $extra));
    ph_exit();
}

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) jsonOut(false, 'Non autorise.');

$pdo         = getDB();
$broadcastId = (int)($_POST['broadcast_id'] ?? 0);
$option      = $_POST['option'] ?? 'same'; // 'same' | 'new'
$newUserIds  = !empty($_POST['user_ids']) ? json_decode($_POST['user_ids'], true) : null;

if (!$broadcastId) jsonOut(false, 'ID de message invalide.');

// ── Charger le broadcast ──────────────────────────────────────
$bc = $pdo->prepare("SELECT * FROM broadcasts WHERE id=? LIMIT 1");
$bc->execute([$broadcastId]);
$broadcast = $bc->fetch(PDO::FETCH_ASSOC);
if (!$broadcast) jsonOut(false, 'Message introuvable.');

// ── Récupérer le nom de l'appli ───────────────────────────────
$appName = APP_NAME;
try { $r=$pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch(); if($r) $appName=$r['setting_value']; } catch(Exception $e){}

// ── Déterminer les destinataires ──────────────────────────────
if ($option === 'same') {
    // Mêmes que lors du premier envoi
    $rs = $pdo->prepare("SELECT u.id, u.fullname, u.email FROM broadcast_recipients br JOIN users u ON u.id=br.user_id WHERE br.broadcast_id=? AND u.is_active=1");
    $rs->execute([$broadcastId]);
    $recipients = $rs->fetchAll(PDO::FETCH_ASSOC);
    $targetBroadcastId = $broadcastId; // Pas de nouvelle ligne
} else {
    // Nouveaux destinataires → créer un nouveau broadcast
    if (empty($newUserIds)) jsonOut(false, 'Aucun destinataire specifie.');
    $validIds  = array_map('intval', $newUserIds);
    $placeholders = implode(',', array_fill(0, count($validIds), '?'));
    $rs = $pdo->prepare("SELECT id, fullname, email FROM users WHERE id IN ($placeholders) AND is_active=1");
    $rs->execute($validIds);
    $recipients = $rs->fetchAll(PDO::FETCH_ASSOC);

    // Vérifier si mêmes personnes (dans ce cas, pas de création)
    $oldIds = $pdo->prepare("SELECT user_id FROM broadcast_recipients WHERE broadcast_id=? ORDER BY user_id");
    $oldIds->execute([$broadcastId]);
    $oldList = array_map('intval', $oldIds->fetchAll(PDO::FETCH_COLUMN));
    $newList = array_map('intval', array_column($recipients,'id'));
    sort($oldList); sort($newList);

    if ($oldList === $newList) {
        // Même liste → même broadcast, pas de nouvelle ligne
        $targetBroadcastId = $broadcastId;
    } else {
        // Différent → nouvelle ligne
        $pdo->prepare("INSERT INTO broadcasts (title,message,image_path,created_by,created_at) VALUES (?,?,?,?,NOW())")
            ->execute([$broadcast['title'], $broadcast['message'], $broadcast['image_path'], $adminId]);
        $targetBroadcastId = (int)$pdo->lastInsertId();
    }
}

if (empty($recipients)) jsonOut(false, 'Aucun destinataire valide.');

$r = \App\Services\Diffusion::envoyer($targetBroadcastId, $recipients);
jsonOut(true, $r['message'], ['sent' => $r['sent'], 'failed' => $r['failed'], 'broadcast_id' => $targetBroadcastId]);
