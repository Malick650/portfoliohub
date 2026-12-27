<?php
// pages/utilisateur/stats.php

if (!isset($_SESSION["user_id"])) { ph_header("Location: " . BASE_PATH . "/login"); ph_exit(); }
checkUserStillExists();
if (isset($_SESSION['is_blocked']) && $_SESSION['is_blocked'] == 1) { ph_header('Location: ' . BASE_PATH . '/bloque'); ph_exit(); }

$user_id       = (int)$_SESSION['user_id'];
$user_name     = $_SESSION['user_name']  ?? 'Utilisateur';
$user_email    = $_SESSION['user_email'] ?? '';
$user_prenom   = explode(' ', $user_name)[0];
$user_initials = mb_strtoupper(mb_substr($user_prenom,0,1).(strpos($user_name,' ')!==false?mb_substr(strrchr($user_name,' '),1,1):''));
$user_avatar_url = null;
$user_plan_name  = 'Gratuit';
$user_plan_id    = null;
$user_plan_prix  = 0;
$nb_notifs_unread = 0;
$nb_support_unread = 0;
$premium_plan_nom = 'Premium';
$premium_plan_id  = null;
$can_delete       = false; // can delete if plan price != 0

$active_tab = $_GET['tab'] ?? 'portfolios';
if (!in_array($active_tab, ['portfolios', 'cv'])) $active_tab = 'portfolios';

$selected_pf_id = isset($_GET['pf']) ? (int)$_GET['pf'] : 0;
$selected_cv_id = isset($_GET['cv']) ? (int)$_GET['cv'] : 0;
$date_from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to   = $_GET['to']   ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) $date_from = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to))   $date_to   = date('Y-m-d');
$sort = $_GET['sort'] ?? 'vues';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date_from)) $date_from = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date_to))   $date_to   = date('Y-m-d');
if ($date_from > $date_to) $date_from = $date_to;
if (!in_array($active_tab, ['portfolios','cv'], true)) $active_tab = 'portfolios';
if (!in_array($sort, ['vues','likes','date'])) $sort = 'vues';

// --- Handle DELETE actions ---
$delete_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = getDB();
    $dynamicAppName = getAppName($pdo);
        // Re-check plan price for security
        $stmtChk = $pdo->prepare("SELECT a.prix FROM users u LEFT JOIN abonnements a ON a.id=u.plan WHERE u.id=? LIMIT 1");
        $stmtChk->execute([$user_id]);
        $planPrix = (float)($stmtChk->fetchColumn() ?? 0);
        if ($planPrix > 0) {
            if ($_POST['action'] === 'delete_portfolio' && !empty($_POST['portfolio_id'])) {
                $pid = (int)$_POST['portfolio_id'];
                // Verify ownership
                $stmtOwn = $pdo->prepare("SELECT id FROM portfolios WHERE id=? AND user_id=?");
                $stmtOwn->execute([$pid, $user_id]);
                if ($stmtOwn->fetch()) {
                    // Empêcher la suppression tant que des personnes ont encore accès
                    // (partage non retiré) — évite de casser l'accès de collaborateurs
                    // encore actifs sans avertissement.
                    ensureCollaborateursTable($pdo);
                    // On nettoie d'abord les lignes fantômes : un collaborateur dont le
                    // compte a depuis été supprimé (ex: auto-suppression de compte sans
                    // avoir été retiré ici) reste en base mais n'apparaît plus dans la
                    // liste affichée (jointure sur users). Sans ce nettoyage, la
                    // suppression restait bloquée à tort même quand "tout le monde"
                    // visible avait déjà été retiré.
                    $pdo->prepare("
                        DELETE c FROM collaborateurs c
                        LEFT JOIN users u ON u.id = c.user_id
                        WHERE c.item_type='portfolio' AND c.item_id=? AND u.id IS NULL
                    ")->execute([$pid]);
                    $stmtShared = $pdo->prepare("
                        SELECT COUNT(*) FROM collaborateurs c
                        INNER JOIN users u ON u.id = c.user_id
                        WHERE c.item_type='portfolio' AND c.item_id=?
                    ");
                    $stmtShared->execute([$pid]);
                    $nbShared = (int)$stmtShared->fetchColumn();
                    if ($nbShared > 0) {
                        $delete_msg = 'portfolio_delete_blocked_shared';
                    } else {
                        $pdo->prepare("DELETE FROM portfolio_visites WHERE portfolio_id=?")->execute([$pid]);
                        $pdo->prepare("DELETE FROM portfolio_likes WHERE portfolio_id=?")->execute([$pid]);
                        $pdo->prepare("DELETE FROM portfolio_notifications WHERE portfolio_id=?")->execute([$pid]);
                        $pdo->prepare("DELETE FROM collaborateurs WHERE item_type='portfolio' AND item_id=?")->execute([$pid]);
                        $pdo->prepare("DELETE FROM portfolios WHERE id=? AND user_id=?")->execute([$pid, $user_id]);
                        $delete_msg = 'portfolio_deleted';
                        if ($selected_pf_id === $pid) $selected_pf_id = 0;
                    }
                }
            } elseif ($_POST['action'] === 'delete_cv' && !empty($_POST['cv_id'])) {
                $cid = (int)$_POST['cv_id'];
                $stmtOwn = $pdo->prepare("SELECT id FROM cv WHERE id=? AND user_id=?");
                $stmtOwn->execute([$cid, $user_id]);
                if ($stmtOwn->fetch()) {
                    // Même contrainte pour les CV partagés
                    ensureCollaborateursTable($pdo);
                    // Nettoyage des lignes fantômes (collaborateur dont le compte a
                    // été supprimé depuis) avant de vérifier s'il reste des personnes.
                    $pdo->prepare("
                        DELETE c FROM collaborateurs c
                        LEFT JOIN users u ON u.id = c.user_id
                        WHERE c.item_type='cv' AND c.item_id=? AND u.id IS NULL
                    ")->execute([$cid]);
                    $stmtShared = $pdo->prepare("
                        SELECT COUNT(*) FROM collaborateurs c
                        INNER JOIN users u ON u.id = c.user_id
                        WHERE c.item_type='cv' AND c.item_id=?
                    ");
                    $stmtShared->execute([$cid]);
                    $nbShared = (int)$stmtShared->fetchColumn();
                    if ($nbShared > 0) {
                        $delete_msg = 'cv_delete_blocked_shared';
                    } else {
                        $pdo->prepare("DELETE FROM collaborateurs WHERE item_type='cv' AND item_id=?")->execute([$cid]);
                        $pdo->prepare("DELETE FROM cv WHERE id=? AND user_id=?")->execute([$cid, $user_id]);
                        $delete_msg = 'cv_deleted';
                    }
                }
            }
        }
    } catch (Exception $e) {}
    // Redirect to avoid re-POST
    $redirect = BASE_PATH . '/utilisateur/stats?tab=' . $active_tab . '&pf=' . $selected_pf_id . '&cv=' . $selected_cv_id . '&from=' . $date_from . '&to=' . $date_to . '&sort=' . $sort . '&msg=' . $delete_msg;
    ph_header('Location: ' . $redirect);
    ph_exit();
}

$portfolios        = [];
$cvList            = [];
$selected_portfolio= null;
$chart_labels      = [];
$chart_data        = [];
$top_pays          = [];
$top_devices       = [];
$top_sources       = [];
$top_browsers      = [];
$top_os            = [];
$recent_visits     = [];
$total_likes_sel   = 0;
$total_vues_sel    = 0;
$total_pays_sel    = 0;
$global_vues       = 0;
$global_likes      = 0;
$global_portfolios = 0;
$global_pays       = 0;
$global_cvs        = 0;
$vues_periode      = 0;

// --- CV detail (miroir des variables portfolio) ---
$selected_cv       = null;
$chart_labels_cv   = [];
$chart_data_cv     = [];
$top_pays_cv       = [];
$top_devices_cv    = [];
$top_sources_cv    = [];
$top_browsers_cv   = [];
$top_os_cv         = [];
$recent_visits_cv  = [];
$total_vues_sel_cv = 0;
$total_pays_sel_cv = 0;
$global_vues_cv    = 0;
$global_pays_cv    = 0;
$vues_periode_cv   = 0;

function taS(string $dt): string {
    $d = time() - strtotime($dt);
    if ($d < 60)     return "A l'instant";
    if ($d < 3600)   return 'Il y a '.floor($d/60).' min';
    if ($d < 86400)  return 'Il y a '.floor($d/3600).'h';
    if ($d < 604800) return 'Il y a '.floor($d/86400).'j';
    return date('d/m/Y', strtotime($dt));
}

try {
    $pdo = getDB();
    $dynamicAppName = getAppName($pdo);

    $stmtU = $pdo->prepare("SELECT fullname,email,avatar_url,plan FROM users WHERE id=? LIMIT 1");
    $stmtU->execute([$user_id]);
    $dbU = $stmtU->fetch();
    if ($dbU) {
        $user_name       = $dbU['fullname']   ?? $user_name;
        $user_email      = $dbU['email']      ?? $user_email;
        $user_avatar_url = $dbU['avatar_url'] ?? null;
        $user_plan_id    = $dbU['plan']       ?? null;
        $user_prenom     = explode(' ', $user_name)[0];
        $user_initials   = mb_strtoupper(mb_substr($user_prenom,0,1).(strpos($user_name,' ')!==false?mb_substr(strrchr($user_name,' '),1,1):''));
    }

    $allPlans = $pdo->query("SELECT id,nom,prix FROM abonnements ORDER BY prix ASC")->fetchAll();
    if (!empty($allPlans)) {
        $s = $allPlans;
        usort($s, fn($a,$b) => (float)$b['prix'] <=> (float)$a['prix']);
        $premium_plan_id  = $s[0]['id'];
        $premium_plan_nom = $s[0]['nom'];
        foreach ($allPlans as $pl) {
            if ($pl['id'] == $user_plan_id) {
                $user_plan_name = $pl['nom'];
                $user_plan_prix = (float)$pl['prix'];
                break;
            }
        }
    }
    // can delete if plan price != 0
    $can_delete = ($user_plan_prix > 0);

    $stmtN = $pdo->prepare("SELECT COUNT(*) FROM portfolio_notifications WHERE user_id=? AND is_read=0");
    $stmtN->execute([$user_id]);
    $nb_notifs_unread = (int)$stmtN->fetchColumn();
    try {
        $stmtSup = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $stmtSup->execute([$user_id]);
        $nb_support_unread = (int)$stmtSup->fetchColumn();
    } catch (Exception $e) {}

    $orderSQL = match($sort) {
        'likes' => 'nb_likes DESC, nb_visites DESC',
        'date'  => 'p.created_at DESC',
        default => 'nb_visites DESC, nb_likes DESC',
    };

    $stmtPf = $pdo->prepare("
        SELECT p.id, p.slug, p.prenom, p.nom, p.titre, p.photo_path, p.est_publie,
               p.created_at, p.updated_at, t.nom AS template_nom,
               COALESCE((SELECT COUNT(*) FROM portfolio_visites v WHERE v.portfolio_id=p.id),0) AS nb_visites,
               COALESCE((SELECT COUNT(*) FROM portfolio_likes l WHERE l.portfolio_id=p.id),0) AS nb_likes
        FROM portfolios p
        LEFT JOIN templates t ON t.id=p.template_id
        WHERE p.user_id=?
        ORDER BY $orderSQL
    ");
    $stmtPf->execute([$user_id]);
    $portfolios        = $stmtPf->fetchAll();
    $global_portfolios = count($portfolios);
    foreach ($portfolios as $pf) { $global_vues += (int)$pf['nb_visites']; $global_likes += (int)$pf['nb_likes']; }

    // CV list — avec compteur de vues par CV (miroir des portfolios)
    try {
        $stmtCv = $pdo->prepare("
            SELECT c.id, c.slug, c.prenom, c.nom, c.titre_poste, c.est_publie, c.photo_path, c.created_at, c.updated_at,
                   COALESCE((SELECT COUNT(*) FROM cv_visites v WHERE v.cv_id=c.id),0) AS nb_visites
            FROM cv c
            WHERE c.user_id=?
            ORDER BY nb_visites DESC, c.updated_at DESC
        ");
        $stmtCv->execute([$user_id]);
        $cvList = $stmtCv->fetchAll();
        $global_cvs = count($cvList);
        foreach ($cvList as $cv) { $global_vues_cv += (int)$cv['nb_visites']; }
    } catch (Exception $e) { $cvList = []; $global_cvs = 0; }

    if ($selected_pf_id === 0 && !empty($portfolios)) $selected_pf_id = (int)$portfolios[0]['id'];
    if ($selected_pf_id > 0) {
        foreach ($portfolios as $pf) {
            if ((int)$pf['id'] === $selected_pf_id) { $selected_portfolio = $pf; break; }
        }
        if (!$selected_portfolio) $selected_pf_id = 0;
    }

    if ($selected_pf_id > 0) {
        $r = $pdo->prepare("SELECT COUNT(*) FROM portfolio_visites WHERE portfolio_id=?");
        $r->execute([$selected_pf_id]); $total_vues_sel = (int)$r->fetchColumn();
        $r = $pdo->prepare("SELECT COUNT(*) FROM portfolio_likes WHERE portfolio_id=?");
        $r->execute([$selected_pf_id]); $total_likes_sel = (int)$r->fetchColumn();
        $r = $pdo->prepare("SELECT COUNT(DISTINCT pays_code) FROM portfolio_visites WHERE portfolio_id=? AND pays_code IS NOT NULL");
        $r->execute([$selected_pf_id]); $total_pays_sel = (int)$r->fetchColumn();

        $stmtC = $pdo->prepare("SELECT DATE(COALESCE(visited_at,visite_date)) AS jour, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY jour ORDER BY jour ASC");
        $stmtC->execute([$selected_pf_id, $date_from, $date_to]);
        $chartRows = $stmtC->fetchAll();
        $chartMap  = [];
        foreach ($chartRows as $cr) $chartMap[$cr['jour']] = (int)$cr['nb'];
        $cur = new DateTime($date_from); $end = new DateTime($date_to);
        while ($cur <= $end) {
            $d = $cur->format('Y-m-d');
            $chart_labels[] = $cur->format('d/m');
            $chart_data[]   = $chartMap[$d] ?? 0;
            $cur->modify('+1 day');
        }
        $vues_periode = array_sum($chart_data);

        $stmtPays = $pdo->prepare("SELECT pays_nom, pays_code, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? AND pays_nom IS NOT NULL GROUP BY pays_nom,pays_code ORDER BY nb DESC LIMIT 8");
        $stmtPays->execute([$selected_pf_id, $date_from, $date_to]); $top_pays = $stmtPays->fetchAll();

        $stmtDev = $pdo->prepare("SELECT device_type, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY device_type ORDER BY nb DESC");
        $stmtDev->execute([$selected_pf_id, $date_from, $date_to]); $top_devices = $stmtDev->fetchAll();

        $stmtSrc = $pdo->prepare("SELECT COALESCE(traffic_source,'direct') AS source, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY source ORDER BY nb DESC LIMIT 6");
        $stmtSrc->execute([$selected_pf_id, $date_from, $date_to]); $top_sources = $stmtSrc->fetchAll();

        $stmtBr = $pdo->prepare("SELECT COALESCE(navigateur,'Autre') AS nav, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY nav ORDER BY nb DESC LIMIT 5");
        $stmtBr->execute([$selected_pf_id, $date_from, $date_to]); $top_browsers = $stmtBr->fetchAll();

        $stmtOs = $pdo->prepare("SELECT COALESCE(os,'Inconnu') AS os_name, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY os_name ORDER BY nb DESC LIMIT 5");
        $stmtOs->execute([$selected_pf_id, $date_from, $date_to]); $top_os = $stmtOs->fetchAll();

        $stmtRV = $pdo->prepare("SELECT pays_nom,pays_code,ville,region,device_type,navigateur,browser_version,os,phone_model,traffic_source,langue_navigateur,isp,visited_at,visite_date FROM portfolio_visites WHERE portfolio_id=? ORDER BY COALESCE(visited_at,visite_date) DESC LIMIT 15");
        $stmtRV->execute([$selected_pf_id]); $recent_visits = $stmtRV->fetchAll();
    }

    $stmtGP = $pdo->prepare("SELECT COUNT(DISTINCT v.pays_code) FROM portfolio_visites v JOIN portfolios p ON p.id=v.portfolio_id WHERE p.user_id=? AND v.pays_code IS NOT NULL");
    $stmtGP->execute([$user_id]); $global_pays = (int)$stmtGP->fetchColumn();

    // ── DETAIL CV SELECTIONNE (miroir exact du détail portfolio) ──
    if ($selected_cv_id === 0 && !empty($cvList)) $selected_cv_id = (int)$cvList[0]['id'];
    if ($selected_cv_id > 0) {
        foreach ($cvList as $cv) {
            if ((int)$cv['id'] === $selected_cv_id) { $selected_cv = $cv; break; }
        }
        if (!$selected_cv) $selected_cv_id = 0;
    }

    if ($selected_cv_id > 0) {
        $r = $pdo->prepare("SELECT COUNT(*) FROM cv_visites WHERE cv_id=?");
        $r->execute([$selected_cv_id]); $total_vues_sel_cv = (int)$r->fetchColumn();
        $r = $pdo->prepare("SELECT COUNT(DISTINCT pays_code) FROM cv_visites WHERE cv_id=? AND pays_code IS NOT NULL");
        $r->execute([$selected_cv_id]); $total_pays_sel_cv = (int)$r->fetchColumn();

        $stmtCC = $pdo->prepare("SELECT DATE(COALESCE(visited_at,visite_date)) AS jour, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY jour ORDER BY jour ASC");
        $stmtCC->execute([$selected_cv_id, $date_from, $date_to]);
        $chartRowsCv = $stmtCC->fetchAll();
        $chartMapCv  = [];
        foreach ($chartRowsCv as $cr) $chartMapCv[$cr['jour']] = (int)$cr['nb'];
        $curCv = new DateTime($date_from); $endCv = new DateTime($date_to);
        while ($curCv <= $endCv) {
            $d = $curCv->format('Y-m-d');
            $chart_labels_cv[] = $curCv->format('d/m');
            $chart_data_cv[]   = $chartMapCv[$d] ?? 0;
            $curCv->modify('+1 day');
        }
        $vues_periode_cv = array_sum($chart_data_cv);

        $stmtPaysCv = $pdo->prepare("SELECT pays_nom, pays_code, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? AND pays_nom IS NOT NULL GROUP BY pays_nom,pays_code ORDER BY nb DESC LIMIT 8");
        $stmtPaysCv->execute([$selected_cv_id, $date_from, $date_to]); $top_pays_cv = $stmtPaysCv->fetchAll();

        $stmtDevCv = $pdo->prepare("SELECT device_type, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY device_type ORDER BY nb DESC");
        $stmtDevCv->execute([$selected_cv_id, $date_from, $date_to]); $top_devices_cv = $stmtDevCv->fetchAll();

        $stmtSrcCv = $pdo->prepare("SELECT COALESCE(traffic_source,'direct') AS source, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY source ORDER BY nb DESC LIMIT 6");
        $stmtSrcCv->execute([$selected_cv_id, $date_from, $date_to]); $top_sources_cv = $stmtSrcCv->fetchAll();

        $stmtBrCv = $pdo->prepare("SELECT COALESCE(navigateur,'Autre') AS nav, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY nav ORDER BY nb DESC LIMIT 5");
        $stmtBrCv->execute([$selected_cv_id, $date_from, $date_to]); $top_browsers_cv = $stmtBrCv->fetchAll();

        $stmtOsCv = $pdo->prepare("SELECT COALESCE(os,'Inconnu') AS os_name, COUNT(*) AS nb FROM cv_visites WHERE cv_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY os_name ORDER BY nb DESC LIMIT 5");
        $stmtOsCv->execute([$selected_cv_id, $date_from, $date_to]); $top_os_cv = $stmtOsCv->fetchAll();

        $stmtRVCv = $pdo->prepare("SELECT pays_nom,pays_code,ville,region,device_type,navigateur,browser_version,os,phone_model,traffic_source,langue_navigateur,isp,visited_at,visite_date FROM cv_visites WHERE cv_id=? ORDER BY COALESCE(visited_at,visite_date) DESC LIMIT 15");
        $stmtRVCv->execute([$selected_cv_id]); $recent_visits_cv = $stmtRVCv->fetchAll();
    }

    $stmtGPCv = $pdo->prepare("SELECT COUNT(DISTINCT v.pays_code) FROM cv_visites v JOIN cv c ON c.id=v.cv_id WHERE c.user_id=? AND v.pays_code IS NOT NULL");
    $stmtGPCv->execute([$user_id]); $global_pays_cv = (int)$stmtGPCv->fetchColumn();

} catch (Exception $e) { /* silencieux */ }

return get_defined_vars();
