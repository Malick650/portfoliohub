<?php
/**
 * GET /api/offres-emploi/live[?admin=1]
 * Appelé en arrière-plan par les pages « Offres d'emploi » (utilisateur et admin) :
 *  1) lit les sources dont la fréquence est écoulée (plus besoin de cliquer sur « Vérifier maintenant »
 *     ni d'avoir une tâche cron — la tâche cron reste possible et compatible) ;
 *  2) renvoie une « version » des offres : la page se met à jour toute seule quand elle change.
 */



ph_header('Content-Type: application/json; charset=utf-8');
ph_header('Cache-Control: no-store');

$uid = (int)($_SESSION['user_id'] ?? 0);
if (!$uid) { ph_status(401); echo json_encode(['success' => false]); ph_exit(); }
$wantAdmin = !empty($_GET['admin']) && \App\Support\Admin\Droits::peut('offres-emploi');
// Libère le verrou de session : l'import peut durer plusieurs secondes et ne doit pas bloquer les autres pages de l'utilisateur
session_write_close();

try {
    $pdo = getDB();
    jobsEnsureTables($pdo);
    // Lecture des sources échues : seulement quand le navigateur le demande (imp=1, ~1 fois par minute)
    $r = !empty($_GET['imp']) ? jobsAutoImportDue($pdo, 2, 25) : ['nouvelles' => 0];
    echo json_encode(['success' => true, 'v' => jobsVersion($pdo, $wantAdmin), 'nouvelles' => (int)$r['nouvelles']]);
} catch (Throwable $e) {
    echo json_encode(['success' => false]);
}
