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

// pages/admin/users/reset_modifications.php
// Réinitialise, pour UN utilisateur donné, tous les compteurs de
// modifications (nb_modifications) qui peuvent bloquer un plan gratuit :
//   - ses propres portfolios (table portfolios)
//   - ses propres CV (table cv)
//   - son propre quota en tant que COLLABORATEUR sur des éléments partagés
//     avec lui (table collaborateurs, quota basé sur SON abonnement)
// N'affecte jamais le quota des AUTRES collaborateurs sur les éléments de
// cet utilisateur : seule sa propre ligne collaborateurs (user_id = lui)
// est concernée.

ph_header('Content-Type: application/json');

try {
    $pdo = getDB();
    $input = json_decode(file_get_contents('php://input'), true);

    $userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;

    if (!$userId) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'Paramètre user_id manquant']);
        ph_exit();
    }

    $stmtChk = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $stmtChk->execute([$userId]);
    if (!$stmtChk->fetch()) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
        ph_exit();
    }

    $pdo->beginTransaction();

    $pdo->prepare("UPDATE portfolios SET nb_modifications = 0 WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("UPDATE cv SET nb_modifications = 0 WHERE user_id = ?")->execute([$userId]);

    try {
        if (!function_exists('ensureCollaborateursTable')) require_once __DIR__ . '/../../../config/database.php';
        ensureCollaborateursTable($pdo);
        $pdo->prepare("UPDATE collaborateurs SET nb_modifications = 0 WHERE user_id = ?")->execute([$userId]);
    } catch (Exception $e) {
        // Non bloquant : si la table collaborateurs n'existe pas encore, on ignore.
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Limite de modification réinitialisée pour cet utilisateur'
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}
