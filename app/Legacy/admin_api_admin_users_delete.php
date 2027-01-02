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

// pages/admin/users/delete.php

ph_header('Content-Type: application/json');

try {
    $pdo = getDB();
    $input = json_decode(file_get_contents('php://input'), true);

    $userId = $input['user_id'] ?? null;

    if (!$userId) {
        ph_status(400);
        echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
        ph_exit();
    }

    if ((int) $userId === (int) $_SESSION['user_id']) {
        ph_status(403);
        echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre compte']);
        ph_exit();
    }

    $userId = (int)$userId;
    $existe = $pdo->prepare('SELECT 1 FROM users WHERE id = ?'); $existe->execute([$userId]);
    if (!$existe->fetchColumn()) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Ce compte n\'existe plus.']);
        ph_exit();
    }
    adminProtegeCompte((int) $userId);   // le compte d'un administrateur n'est modifiable que par un super-administrateur (D-067)

    // ── Nettoyage en cascade ─────────────────────────────────
    // Sans ça, les portfolios/CV de l'utilisateur supprimé restent orphelins
    // en base : ils disparaissent de toutes les listes admin (qui joignent
    // sur users), mais restent comptés dans les totaux du dashboard
    // (COUNT(*) FROM portfolios / cv), ce qui fait dériver les chiffres
    // affichés vers le haut au fil des suppressions de comptes.
    $pdo->beginTransaction();
    try {
        $pfIds = $pdo->prepare("SELECT id FROM portfolios WHERE user_id = ?");
        $pfIds->execute([$userId]);
        $pfIds = $pfIds->fetchAll(PDO::FETCH_COLUMN);

        $cvIds = $pdo->prepare("SELECT id FROM cv WHERE user_id = ?");
        $cvIds->execute([$userId]);
        $cvIds = $cvIds->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($pfIds)) {
            $ph = implode(',', array_fill(0, count($pfIds), '?'));
            try { $pdo->prepare("DELETE FROM portfolio_visites WHERE portfolio_id IN ($ph)")->execute($pfIds); } catch (Exception $e) {}
            try { $pdo->prepare("DELETE FROM paiement WHERE portfolio_id IN ($ph)")->execute($pfIds); } catch (Exception $e) {}
            try { $pdo->prepare("DELETE FROM collaborateurs WHERE item_type='portfolio' AND item_id IN ($ph)")->execute($pfIds); } catch (Exception $e) {}
        }
        if (!empty($cvIds)) {
            $ph = implode(',', array_fill(0, count($cvIds), '?'));
            try { $pdo->prepare("DELETE FROM paiement_cv WHERE cv_id IN ($ph)")->execute($cvIds); } catch (Exception $e) {}
            try { $pdo->prepare("DELETE FROM collaborateurs WHERE item_type='cv' AND item_id IN ($ph)")->execute($cvIds); } catch (Exception $e) {}
        }

        try { $pdo->prepare("DELETE FROM paiement WHERE user_id = ?")->execute([$userId]); } catch (Exception $e) {}
        try { $pdo->prepare("DELETE FROM conseils_abonnement WHERE user_id = ?")->execute([$userId]); } catch (Exception $e) {}
        try { $pdo->prepare("DELETE FROM usage_service WHERE user_id = ?")->execute([$userId]); } catch (Exception $e) {}
        try { $pdo->prepare("DELETE FROM paiement_cv WHERE user_id = ?")->execute([$userId]); } catch (Exception $e) {}
        try { $pdo->prepare("DELETE FROM collaborateurs WHERE owner_id = ? OR user_id = ?")->execute([$userId, $userId]); } catch (Exception $e) {}

        $pdo->prepare("DELETE FROM cv WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM portfolios WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Utilisateur supprimé']);
    } catch (Exception $eTx) {
        $pdo->rollBack();
        throw $eTx;
    }
} catch (Exception $e) {
    ph_status(500);
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}