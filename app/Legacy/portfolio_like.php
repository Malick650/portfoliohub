<?php

// pages/utilisateur/portfolio/like.php
// POST /api/utilisateur/portfolio/like
// Body JSON : { portfolio_id: int }
// Retourne  : { success, liked, count }

$userId = (int)$_SESSION['user_id'];

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
$portfolioId = (int)($data['portfolio_id'] ?? 0);

if ($portfolioId <= 0) {
    echo json_encode(['success' => false, 'message' => 'portfolio_id invalide']);
    ph_exit();
}

if (isset($_SESSION['user_id'])) checkUserStillExists();

try {
    $pdo = getDB();

    // Vérifier que le portfolio existe et est publié — même règle que le fil
    // social (pages/utilisateur/social.php) : est_publie = 1 ET (paiement
    // réussi OU propriétaire sur un abonnement payant, publié directement).
    $stmtChk = $pdo->prepare("
        SELECT p.id FROM portfolios p
        WHERE p.id = ?
          AND p.est_publie = 1
          AND (
              (SELECT COUNT(*) FROM paiement pm2 WHERE pm2.portfolio_id = p.id AND pm2.statut = 'success') > 0
              OR
              EXISTS (SELECT 1 FROM users u JOIN abonnements a ON a.id = u.plan WHERE u.id = p.user_id AND COALESCE(a.prix, 0) > 0)
          )
          " . (adminDisabledColumnReady($pdo, 'portfolios') ? ' AND p.desactive_admin <> 1' : '') . "
        LIMIT 1
    ");
    $stmtChk->execute([$portfolioId]);
    if (!$stmtChk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Portfolio introuvable ou non publié']);
        ph_exit();
    }

    // Vérifier si déjà liké
    $stmtExist = $pdo->prepare("SELECT id FROM portfolio_likes WHERE portfolio_id = ? AND user_id = ?");
    $stmtExist->execute([$portfolioId, $userId]);
    $existingLike = $stmtExist->fetch();

    if ($existingLike) {
        // Unlike
        $pdo->prepare("DELETE FROM portfolio_likes WHERE portfolio_id = ? AND user_id = ?")->execute([$portfolioId, $userId]);
        $liked = false;

        // Supprimer la notification associée si elle existe
        $pdo->prepare("DELETE FROM portfolio_notifications WHERE type='like' AND portfolio_id=? AND from_user_id=?")->execute([$portfolioId, $userId]);
    } else {
        // Like
        $pdo->prepare("INSERT INTO portfolio_likes (portfolio_id, user_id) VALUES (?, ?)")->execute([$portfolioId, $userId]);
        $liked = true;

        // Créer une notification pour le propriétaire du portfolio
        $stmtOwner = $pdo->prepare("SELECT user_id FROM portfolios WHERE id = ?");
        $stmtOwner->execute([$portfolioId]);
        $owner = $stmtOwner->fetchColumn();
        if ($owner && (int)$owner !== $userId) {
            $pdo->prepare("
                INSERT INTO portfolio_notifications (user_id, type, portfolio_id, from_user_id)
                VALUES (?, 'like', ?, ?)
                ON DUPLICATE KEY UPDATE created_at = NOW(), is_read = 0
            ")->execute([$owner, $portfolioId, $userId]);
        }
    }

    // Compter le nombre total de likes
    $count = (int)$pdo->prepare("SELECT COUNT(*) FROM portfolio_likes WHERE portfolio_id = ?")->execute([$portfolioId]) ? 0 : 0;
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM portfolio_likes WHERE portfolio_id = ?");
    $stmtCount->execute([$portfolioId]);
    $count = (int)$stmtCount->fetchColumn();

    echo json_encode(['success' => true, 'liked' => $liked, 'count' => $count]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}