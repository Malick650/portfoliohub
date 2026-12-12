<?php
// Endpoint AJAX: retourne les données du graphe et statistiques en JSON

if (!isset($_SESSION['user_id'])) { ph_status(401); echo json_encode(['error'=>'auth']); ph_exit(); }

checkUserStillExists();
ph_header('Content-Type: application/json; charset=utf-8');
ph_header('X-Content-Type-Options: nosniff');

$user_id        = (int)$_SESSION['user_id'];
$selected_pf_id = isset($_GET['pf']) ? (int)$_GET['pf'] : 0;
$date_from      = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to        = $_GET['to']   ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) $date_from = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to))   $date_to   = date('Y-m-d');
if ($date_from > $date_to) $date_from = $date_to;

$result = [
    'pf_id'        => $selected_pf_id,
    'date_from'    => $date_from,
    'date_to'      => $date_to,
    'chart_labels' => [],
    'chart_data'   => [],
    'vues_periode' => 0,
    'max_day'      => 0,
    'max_day_lbl'  => '-',
    'top_pays'     => [],
    'top_devices'  => [],
    'top_sources'  => [],
    'top_browsers' => [],
    'top_os'       => [],
    'recent_visits'=> [],
];

try {
    // Vérifier que le portfolio appartient à l'utilisateur
    if ($selected_pf_id > 0) {
        $check = $pdo->prepare("SELECT id FROM portfolios WHERE id=? AND user_id=? LIMIT 1");
        $check->execute([$selected_pf_id, $user_id]);
        if (!$check->fetch()) { echo json_encode(['error'=>'not_found']); ph_exit(); }

        // Données du graphe (vues par jour)
        $stmtC = $pdo->prepare("SELECT DATE(COALESCE(visited_at,visite_date)) AS jour, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY jour ORDER BY jour ASC");
        $stmtC->execute([$selected_pf_id, $date_from, $date_to]);
        $chartMap = [];
        foreach ($stmtC->fetchAll() as $cr) $chartMap[$cr['jour']] = (int)$cr['nb'];

        $cur = new DateTime($date_from); $end = new DateTime($date_to);
        while ($cur <= $end) {
            $d = $cur->format('Y-m-d');
            $result['chart_labels'][] = $cur->format('d/m');
            $result['chart_data'][]   = $chartMap[$d] ?? 0;
            $cur->modify('+1 day');
        }
        $result['vues_periode'] = array_sum($result['chart_data']);
        if (!empty($result['chart_data'])) {
            $mx = array_search(max($result['chart_data']), $result['chart_data']);
            $result['max_day']     = $result['chart_data'][$mx];
            $result['max_day_lbl'] = $result['chart_labels'][$mx] ?? '-';
        }

        // Top pays
        $s = $pdo->prepare("SELECT pays_nom, pays_code, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? AND pays_nom IS NOT NULL GROUP BY pays_nom,pays_code ORDER BY nb DESC LIMIT 8");
        $s->execute([$selected_pf_id, $date_from, $date_to]);
        $result['top_pays'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top devices
        $s = $pdo->prepare("SELECT device_type, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY device_type ORDER BY nb DESC");
        $s->execute([$selected_pf_id, $date_from, $date_to]);
        $result['top_devices'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top sources
        $s = $pdo->prepare("SELECT COALESCE(traffic_source,'direct') AS source, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY source ORDER BY nb DESC LIMIT 6");
        $s->execute([$selected_pf_id, $date_from, $date_to]);
        $result['top_sources'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top navigateurs
        $s = $pdo->prepare("SELECT COALESCE(navigateur,'Autre') AS nav, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY nav ORDER BY nb DESC LIMIT 5");
        $s->execute([$selected_pf_id, $date_from, $date_to]);
        $result['top_browsers'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // Top OS
        $s = $pdo->prepare("SELECT COALESCE(os,'Inconnu') AS os_name, COUNT(*) AS nb FROM portfolio_visites WHERE portfolio_id=? AND DATE(COALESCE(visited_at,visite_date)) BETWEEN ? AND ? GROUP BY os_name ORDER BY nb DESC LIMIT 5");
        $s->execute([$selected_pf_id, $date_from, $date_to]);
        $result['top_os'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // Visites récentes
        $s = $pdo->prepare("SELECT pays_nom,pays_code,ville,region,device_type,navigateur,browser_version,os,phone_model,traffic_source,langue_navigateur,isp,visited_at,visite_date FROM portfolio_visites WHERE portfolio_id=? ORDER BY COALESCE(visited_at,visite_date) DESC LIMIT 15");
        $s->execute([$selected_pf_id]);
        $result['recent_visits'] = $s->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Retourner résultat vide si erreur
}

echo json_encode($result);
