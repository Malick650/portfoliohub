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

// ============================================================
// POST /api/admin/portfolios/assign
// Deux modes (champ "mode") :
//   - "move"  (défaut) : DÉPLACE le portfolio / CV vers un autre compte
//                        (changement de propriétaire, l'ancien perd la gestion).
//   - "share"          : PARTAGE le portfolio / CV avec un ou plusieurs comptes
//                        (le propriétaire reste le même ; les comptes choisis
//                        deviennent collaborateurs en "view" ou "edit").
// Corps JSON : { type: 'portfolio'|'cv', id, mode, user_id | user_ids[],
//                access_level: 'view'|'edit' (partage), csrf_token }
// ============================================================

ph_header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ph_status(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']); ph_exit();
}
$input = json_decode(file_get_contents('php://input'), true) ?: [];
requireCsrfToken($input['csrf_token'] ?? null);

$type   = $input['type'] ?? '';
$id     = (int)($input['id'] ?? 0);
$mode   = ($input['mode'] ?? 'move') === 'share' ? 'share' : 'move';
$table  = $type === 'cv' ? 'cv' : ($type === 'portfolio' ? 'portfolios' : '');
$itemType = $type === 'cv' ? 'cv' : 'portfolio';

// Liste des comptes visés (un seul en mode "move", plusieurs possibles en "share")
$targetIds = [];
if (isset($input['user_ids']) && is_array($input['user_ids'])) {
    foreach ($input['user_ids'] as $u) { $u = (int)$u; if ($u > 0 && !in_array($u, $targetIds, true)) $targetIds[] = $u; }
}
if (!$targetIds && (int)($input['user_id'] ?? 0) > 0) $targetIds[] = (int)$input['user_id'];

if ($table === '' || $id <= 0 || !$targetIds || ($mode === 'move' && count($targetIds) !== 1)) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']); ph_exit();
}

try {
    $pdo = getDB();

    $st = $pdo->prepare("SELECT id, user_id FROM `$table` WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $item = $st->fetch(PDO::FETCH_ASSOC);
    if (!$item) { echo json_encode(['success' => false, 'message' => 'Élément introuvable']); ph_exit(); }
    $oldUserId = (int)$item['user_id'];

    // Comptes de destination valides (non administrateurs, actifs)
    $ph = implode(',', array_fill(0, count($targetIds), '?'));
    $su = $pdo->prepare("SELECT id, fullname, email FROM users WHERE id IN ($ph) AND role != 0 AND is_active = 1");
    $su->execute($targetIds);
    $users = $su->fetchAll(PDO::FETCH_ASSOC);
    if (!$users) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur de destination introuvable ou inactif.']); ph_exit();
    }

    // ───────────── MODE PARTAGE ─────────────
    if ($mode === 'share') {
        $access = ($input['access_level'] ?? 'view') === 'edit' ? 'edit' : 'view';
        ensureCollaborateursTable($pdo);
        $ins = $pdo->prepare("
            INSERT INTO collaborateurs (item_type, item_id, owner_id, user_id, access_level)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE access_level = VALUES(access_level)
        ");
        $shared = [];
        foreach ($users as $u) {
            if ((int)$u['id'] === $oldUserId) continue; // le propriétaire ne se partage pas à lui-même
            $ins->execute([$itemType, $id, $oldUserId, (int)$u['id'], $access]);
            $shared[] = $u['fullname'] ?: $u['email'];
        }
        if (!$shared) {
            echo json_encode(['success' => false, 'message' => 'Cet élément appartient déjà à ce compte.']); ph_exit();
        }
        echo json_encode([
            'success' => true,
            'mode'    => 'share',
            'message' => 'Partagé avec ' . implode(', ', $shared),
            'shared'  => $shared,
        ]);
        ph_exit();
    }

    // ───────────── MODE DÉPLACEMENT ─────────────
    $newUser = $users[0];
    $newUserId = (int)$newUser['id'];
    if ($oldUserId === $newUserId) {
        echo json_encode(['success' => false, 'message' => 'Cet élément appartient déjà à cet utilisateur.']); ph_exit();
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE `$table` SET user_id = ? WHERE id = ?")->execute([$newUserId, $id]);

    // Partages (collaborateurs) : le nouveau propriétaire ne doit pas rester
    // collaborateur de son propre élément, et les collaborateurs restants
    // dépendent désormais du nouveau propriétaire.
    try {
        $pdo->prepare("DELETE FROM collaborateurs WHERE item_type = ? AND item_id = ? AND user_id = ?")
            ->execute([$itemType, $id, $newUserId]);
        $pdo->prepare("UPDATE collaborateurs SET owner_id = ? WHERE item_type = ? AND item_id = ?")
            ->execute([$newUserId, $itemType, $id]);
    } catch (Exception $e) { /* table absente : rien à migrer */ }

    $pdo->commit();
    echo json_encode([
        'success'  => true,
        'mode'     => 'move',
        'message'  => 'Déplacé vers ' . ($newUser['fullname'] ?: $newUser['email']),
        'new_user' => ['id' => $newUserId, 'fullname' => $newUser['fullname'], 'email' => $newUser['email']],
    ]);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[admin assign] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
