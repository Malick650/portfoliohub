<?php
// pages/utilisateur/dashboard_stats.php
// Route : GET /api/utilisateur/dashboard-stats
// Retourne les stats en temps réel pour le polling du dashboard

if (!isset($_SESSION['user_id'])) {
    ph_status(401);
    echo json_encode(['error' => 'non autorisé']);
    ph_exit();
}

checkUserStillExists();
ph_header('Content-Type: application/json; charset=utf-8');

$user_id = (int)$_SESSION['user_id'];

try {
    $pdo = getDB();

    // ── Portfolios ──────────────────────────────────────────────────
    $stmtPf = $pdo->prepare("
        SELECT p.id, p.slug, p.prenom, p.nom,
               COALESCE((SELECT COUNT(*) FROM portfolio_visites v WHERE v.portfolio_id = p.id), 0) AS nb_visites
        FROM portfolios p
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmtPf->execute([$user_id]);
    $portfolios    = $stmtPf->fetchAll(PDO::FETCH_ASSOC);
    $nb_portfolios = count($portfolios);

    // Portfolios partagés avec l'utilisateur (collaboration)
    $nb_portfolios_partages = 0;
    try {
        ensureCollaborateursTable($pdo);
        $stmtSharedPfCount = $pdo->prepare("SELECT COUNT(*) FROM collaborateurs WHERE item_type='portfolio' AND user_id=?");
        $stmtSharedPfCount->execute([$user_id]);
        $nb_portfolios_partages = (int)$stmtSharedPfCount->fetchColumn();
    } catch (Exception $e) { $nb_portfolios_partages = 0; }
    $nb_portfolios_total = $nb_portfolios + $nb_portfolios_partages;
    // Compte direct depuis portfolio_visites pour cohérence avec page notifications
    $stmtTotalV = $pdo->prepare("SELECT COUNT(*) FROM portfolio_visites v JOIN portfolios p ON p.id = v.portfolio_id WHERE p.user_id = ?");
    $stmtTotalV->execute([$user_id]);
    $total_vues = (int)$stmtTotalV->fetchColumn();

    // ── Pays visiteurs portfolio ────────────────────────────────────
    $stmtPays = $pdo->prepare("
        SELECT COUNT(DISTINCT v.pays_code)
        FROM portfolio_visites v
        JOIN portfolios p ON p.id = v.portfolio_id
        WHERE p.user_id = ? AND v.pays_code IS NOT NULL
    ");
    $stmtPays->execute([$user_id]);
    $total_pays = (int)($stmtPays->fetchColumn() ?: 0);

    // ── CV ──────────────────────────────────────────────────────────
    $stmtCvCount = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE user_id = ?");
    $stmtCvCount->execute([$user_id]);
    $nb_cvs = (int)$stmtCvCount->fetchColumn();

    // CV partagés avec l'utilisateur (collaboration)
    $nb_cvs_partages = 0;
    try {
        ensureCollaborateursTable($pdo);
        $stmtSharedCvCount = $pdo->prepare("SELECT COUNT(*) FROM collaborateurs WHERE item_type='cv' AND user_id=?");
        $stmtSharedCvCount->execute([$user_id]);
        $nb_cvs_partages = (int)$stmtSharedCvCount->fetchColumn();
    } catch (Exception $e) { $nb_cvs_partages = 0; }
    $nb_cvs_total = $nb_cvs + $nb_cvs_partages;

    // ── Visites CV ──────────────────────────────────────────────────
    $total_cv_vues = 0;
    try {
        $stmtCvVues = $pdo->prepare("
            SELECT COUNT(*) FROM cv_visites v JOIN cv c ON c.id = v.cv_id WHERE c.user_id = ?
        ");
        $stmtCvVues->execute([$user_id]);
        $total_cv_vues = (int)$stmtCvVues->fetchColumn();
    } catch (Exception $e) { $total_cv_vues = 0; }

    // ── Notifications non lues ──────────────────────────────────────
    $stmtNotif = $pdo->prepare("SELECT COUNT(*) FROM portfolio_notifications WHERE user_id = ? AND is_read = 0");
    $stmtNotif->execute([$user_id]);
    $nb_notifs = (int)$stmtNotif->fetchColumn();

    $nb_support_unread = 0;
    try {
        $stmtSup = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $stmtSup->execute([$user_id]);
        $nb_support_unread = (int)$stmtSup->fetchColumn();
    } catch (Exception $e) {}

    $nb_notifs_total = $nb_notifs + $nb_support_unread;

    // ── Activités récentes (portfolio + CV) ─────────────────────────
    $activites = [];

    // Visites portfolio récentes
    try {
        $stmtAct = $pdo->prepare("
            SELECT v.pays_nom, v.ville, v.device_type,
                   COALESCE(v.visited_at, v.visite_date) AS created_at,
                   p.slug, p.prenom, p.nom, 'portfolio' AS source_type
            FROM portfolio_visites v
            JOIN portfolios p ON p.id = v.portfolio_id
            WHERE p.user_id = ?
            ORDER BY COALESCE(v.visited_at, v.visite_date) DESC LIMIT 5
        ");
        $stmtAct->execute([$user_id]);
        $pfActs = $stmtAct->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pfActs as $act) { $activites[] = $act; }
    } catch (Exception $e) {}

    // Visites CV récentes
    try {
        $stmtCvAct = $pdo->prepare("
            SELECT NULL AS pays_nom, NULL AS ville, 'desktop' AS device_type,
                   v.visited_at AS created_at,
                   c.slug, c.prenom, c.nom, 'cv' AS source_type
            FROM cv_visites v
            JOIN cv c ON c.id = v.cv_id
            WHERE c.user_id = ?
            ORDER BY v.visited_at DESC LIMIT 5
        ");
        $stmtCvAct->execute([$user_id]);
        $cvActs = $stmtCvAct->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cvActs as $act) { $activites[] = $act; }
    } catch (Exception $e) {}

    // Trier par date décroissante et prendre les 5 plus récentes
    usort($activites, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
    });
    $activites = array_slice($activites, 0, 5);

    // Formater les activités pour le JS
    $activitesFormatted = [];
    foreach ($activites as $act) {
        $dt  = $act['created_at'] ?? null;
        $ago = '-';
        if ($dt) {
            $d = time() - strtotime($dt);
            if ($d < 60)       $ago = "À l'instant";
            elseif ($d < 3600) $ago = 'Il y a ' . floor($d / 60) . ' min';
            elseif ($d < 86400)$ago = 'Il y a ' . floor($d / 3600) . 'h';
            elseif ($d < 604800)$ago = 'Il y a ' . floor($d / 86400) . 'j';
            else               $ago = \App\Support\Heure::date('d/m/Y', strtotime($dt));
        }
        $lieu = array_filter([$act['ville'] ?? '', $act['pays_nom'] ?? '']);
        $activitesFormatted[] = [
            'pfName'      => trim(($act['prenom'] ?? '') . ' ' . ($act['nom'] ?? '')) ?: ($act['slug'] ?? ''),
            'lieu'        => implode(', ', array_filter($lieu)) ?: 'Localisation inconnue',
            'device_type' => $act['device_type'] ?? 'desktop',
            'source_type' => $act['source_type'] ?? 'portfolio',
            'timeAgo'     => $ago,
        ];
    }

    // ── Portfolios avec leurs compteurs (pour les cartes) ───────────
    $pfList = [];
    foreach ($portfolios as $pf) {
        $pfList[] = [
            'slug'       => $pf['slug'],
            'nb_visites' => (int)$pf['nb_visites'],
        ];
    }

    echo json_encode([
        'nb_portfolios' => $nb_portfolios_total,
        'total_vues'    => $total_vues,
        'total_pays'    => $total_pays,
        'nb_cvs'        => $nb_cvs_total,
        'total_cv_vues' => $total_cv_vues,
        'nb_notifs'     => $nb_notifs_total,
        'nb_support'    => $nb_support_unread,
        'portfolios'    => $pfList,
        'activites'     => $activitesFormatted,
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
