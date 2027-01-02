<?php

// ============================================================
// pages/utilisateur/parametres/delete_account.php
// ============================================================

if (!defined('BASE_PATH')) { ph_status(403); ph_exit(); }

ph_header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['confirm']) || $data['confirm'] !== 'SUPPRIMER') {
    echo json_encode(['success' => false, 'message' => 'Confirmation invalide.']); ph_exit();
}

try {

if (isset($_SESSION['user_id'])) checkUserStillExists();
    $pdo = getDB();
    $uid = (int)$_SESSION['user_id'];

    $pdo->beginTransaction();

    // 1. Récupérer les avatars locaux et photos de portfolios pour nettoyage
    $stmtAvatar = $pdo->prepare("SELECT avatar_url FROM users WHERE id = ? LIMIT 1");
    $stmtAvatar->execute([$uid]);
    $userRow = $stmtAvatar->fetch(PDO::FETCH_ASSOC);

    // Supprimer l'avatar local
    if ($userRow && !empty($userRow['avatar_url'])) {
        $rel = ltrim(str_replace(BASE_PATH, '', $userRow['avatar_url']), '/');
        $f   = ph_public_file($rel);
        if (file_exists($f) && strpos($f, 'uploads/') !== false) @unlink($f);
    }

    // 2. Supprimer les visites des portfolios de l'utilisateur
    $pdo->prepare("
        DELETE pv FROM portfolio_visites pv
        INNER JOIN portfolios p ON p.id = pv.portfolio_id
        WHERE p.user_id = ?
    ")->execute([$uid]);

    // 3. Supprimer les paiements liés aux portfolios
    $pdo->prepare("
        DELETE pay FROM paiement pay
        INNER JOIN portfolios p ON p.id = pay.portfolio_id
        WHERE p.user_id = ?
    ")->execute([$uid]);

    // 3bis. Supprimer les paiements liés aux CV
    try {
        $pdo->prepare("
            DELETE pay FROM paiement_cv pay
            INNER JOIN cv c ON c.id = pay.cv_id
            WHERE c.user_id = ?
        ")->execute([$uid]);
    } catch (Exception $e) {}
    try { $pdo->prepare("DELETE FROM usage_service WHERE user_id = ?")->execute([$uid]); } catch (Exception $e) {}
    try { $pdo->prepare("DELETE FROM paiement_cv WHERE user_id = ?")->execute([$uid]); } catch (Exception $e) {}
    try { $pdo->prepare("DELETE FROM paiement WHERE user_id = ?")->execute([$uid]); } catch (Exception $e) {}
    try { $pdo->prepare("DELETE FROM conseils_abonnement WHERE user_id = ?")->execute([$uid]); } catch (Exception $e) {}

    // 4. Supprimer les notifications
    $pdo->prepare("DELETE FROM portfolio_notifications WHERE user_id = ?")->execute([$uid]);

    // 4bis. Nettoyer les partages (collaborateurs) : à la fois les éléments que cet
    // utilisateur possédait et partageait (owner_id), et les partages dont il était
    // lui-même bénéficiaire sur les CV/portfolios d'autres personnes (user_id).
    // Sans ce nettoyage, une ligne "fantôme" reste en base : elle disparaît de la
    // liste affichée au propriétaire (jointure sur users), mais continue de bloquer
    // la suppression de son CV/portfolio ("retirez d'abord toutes les personnes")
    // alors qu'il n'y a plus personne à retirer visiblement.
    try {
        if (function_exists('ensureCollaborateursTable')) ensureCollaborateursTable($pdo);
        $pdo->prepare("DELETE FROM collaborateurs WHERE owner_id = ? OR user_id = ?")->execute([$uid, $uid]);
    } catch (Exception $e) {}

    // 5. Supprimer les portfolios
    $stmtPf = $pdo->prepare("SELECT photo_path FROM portfolios WHERE user_id = ?");
    $stmtPf->execute([$uid]);
    $pfs = $stmtPf->fetchAll(PDO::FETCH_ASSOC);
    foreach ($pfs as $pf) {
        if (!empty($pf['photo_path'])) {
            $file = ph_public_file($pf['photo_path']);
            if (file_exists($file)) @unlink($file);
        }
    }
    $pdo->prepare("DELETE FROM portfolios WHERE user_id = ?")->execute([$uid]);

    // 5bis. Supprimer les CV de l'utilisateur (manquait auparavant : ils restaient
    // orphelins en base, invisibles dans les listes mais toujours comptés).
    try { $pdo->prepare("DELETE FROM cv WHERE user_id = ?")->execute([$uid]); } catch (Exception $e) {}

    // 6. Supprimer l'utilisateur
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);

    $pdo->commit();

    // Détruire la session
    session_destroy();

    echo json_encode(['success' => true, 'message' => 'Compte supprimé avec succès.']);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression. Veuillez réessayer.']);
}
