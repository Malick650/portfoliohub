<?php
// pages/utilisateur/stats_ajax.php — AJAX endpoint for stats filters

if (!isset($_SESSION['user_id'])) { ph_status(401); echo json_encode(['error'=>'non autorisé']); ph_exit(); }

checkUserStillExists();
ph_header('Content-Type: application/json; charset=utf-8');

$user_id = (int)$_SESSION['user_id'];
$pf_id   = isset($_GET['pf'])   ? (int)$_GET['pf'] : 0;
$from    = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to      = $_GET['to']   ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');
// Clamp $to to today max
if ($to > date('Y-m-d')) $to = date('Y-m-d');

try {
    $pdo = getDB();

    // Verify portfolio belongs to user
    if ($pf_id > 0) {
        $own = $pdo->prepare("SELECT id FROM portfolios WHERE id=? AND user_id=?");
        $own->execute([$pf_id, $user_id]);
        if (!$own->fetch()) { echo json_encode(['error'=>'portfolio non trouvé']); ph_exit(); }
    }

    // Chart data
    $chart_labels = []; $chart_data = [];
    $total_vues = 0; $total_likes = 0; $total_pays = 0;
    $top_pays = []; $top_devices = []; $top_sources = []; $top_browsers = []; $top_os = [];
    $recent_visits = [];

    if ($pf_id > 0) {
        $r = $pdo->prepare("SELECT COUNT(*) FROM portfolio_visites WHERE portfolio_id=?");
        $r->execute([$pf_id]); $total_vues = (int)$r->fetchColumn();
        $r = $pdo->prepare("SELECT COUNT(*) FROM portfolio_likes WHERE portfolio_id=?");
        $r->execute([$pf_id]); $total_likes = (int)$r->fetchColumn();
        $r = $pdo->prepare("SELECT COUNT(DISTINCT pays_code) FROM portfolio_visites WHERE portfolio_id=? AND pays_code IS NOT NULL");
        $r->execute([$pf_id]); $total_pays = (int)$r->fetchColumn();

        // Chart
        $stmtC = $pdo->prepare("SELECT DATE(COALESCE(visited_at,visite_date)) AS jour, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY jour ORDER BY jour ASC");
        $stmtC->execute([$pf_id, $from, $to]);
        $chartRows = $stmtC->fetchAll(PDO::FETCH_ASSOC);
        $chartMap = [];
        foreach ($chartRows as $cr) $chartMap[$cr['jour']] = (int)$cr['nb'];
        $cur = new DateTime($from); $end = new DateTime($to);
        while ($cur <= $end) {
            $d = $cur->format('Y-m-d');
            $chart_labels[] = $cur->format('d/m');
            $chart_data[]   = $chartMap[$d] ?? 0;
            $cur->modify('+1 day');
        }

        // Top pays
        $s = $pdo->prepare("SELECT pays_nom, pays_code, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? AND pays_nom IS NOT NULL GROUP BY pays_nom,pays_code ORDER BY nb DESC LIMIT 8");
        $s->execute([$pf_id, $from, $to]); $top_pays = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top devices
        $s = $pdo->prepare("SELECT device_type, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY device_type ORDER BY nb DESC");
        $s->execute([$pf_id, $from, $to]); $top_devices = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top sources
        $s = $pdo->prepare("SELECT COALESCE(traffic_source,'direct') AS source, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY source ORDER BY nb DESC LIMIT 6");
        $s->execute([$pf_id, $from, $to]); $top_sources = $s->fetchAll(PDO::FETCH_ASSOC);

        // Browsers
        $s = $pdo->prepare("SELECT COALESCE(navigateur,'Autre') AS nav, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY nav ORDER BY nb DESC LIMIT 5");
        $s->execute([$pf_id, $from, $to]); $top_browsers = $s->fetchAll(PDO::FETCH_ASSOC);

        // OS
        $s = $pdo->prepare("SELECT COALESCE(os,'Inconnu') AS os_name, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY os_name ORDER BY nb DESC LIMIT 5");
        $s->execute([$pf_id, $from, $to]); $top_os = $s->fetchAll(PDO::FETCH_ASSOC);

        // Recent visits
        $s = $pdo->prepare("SELECT pays_nom,pays_code,ville,device_type,navigateur,browser_version,os,phone_model,traffic_source,visited_at,visite_date FROM portfolio_visites WHERE portfolio_id=? ORDER BY COALESCE(visited_at,visite_date) DESC LIMIT 15");
        $s->execute([$pf_id]); $recent_visits = $s->fetchAll(PDO::FETCH_ASSOC);

        // Format time for recent visits
        foreach ($recent_visits as &$v) {
            $dt = $v['visited_at'] ?? $v['visite_date'] ?? null;
            if ($dt) {
                $d = time() - strtotime($dt);
                if ($d < 60) $v['time_ago'] = "À l'instant";
                elseif ($d < 3600) $v['time_ago'] = 'Il y a '.floor($d/60).' min';
                elseif ($d < 86400) $v['time_ago'] = 'Il y a '.floor($d/3600).'h';
                elseif ($d < 604800) $v['time_ago'] = 'Il y a '.floor($d/86400).'j';
                else $v['time_ago'] = date('d/m/Y', strtotime($dt));
            } else {
                $v['time_ago'] = '-';
            }
        }
        unset($v);
    }

    $vues_periode = array_sum($chart_data);
    $max_day = 0; $max_day_lbl = '-';
    if (!empty($chart_data)) {
        $mx = array_search(max($chart_data), $chart_data);
        $max_day = $chart_data[$mx];
        $max_day_lbl = $chart_labels[$mx] ?? '-';
    }

    echo json_encode([
        'chart_labels'  => $chart_labels,
        'chart_data'    => $chart_data,
        'vues_periode'  => $vues_periode,
        'max_day'       => $max_day,
        'max_day_lbl'   => $max_day_lbl,
        'total_vues'    => $total_vues,
        'total_likes'   => $total_likes,
        'total_pays'    => $total_pays,
        'top_pays'      => $top_pays,
        'top_devices'   => $top_devices,
        'top_sources'   => $top_sources,
        'top_browsers'  => $top_browsers,
        'top_os'        => $top_os,
        'recent_visits' => $recent_visits,
        'from_fmt'      => date('d/m/Y', strtotime($from)),
        'to_fmt'        => date('d/m/Y', strtotime($to)),
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
