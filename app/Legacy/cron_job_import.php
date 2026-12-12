<?php
// ============================================================
// cron_job_import.php
// Script CRON — Import automatique des offres d'emploi depuis
// les sources de type « Flux RSS / Atom » ajoutées dans l'admin.
//
// CONFIGURATION CRON (exemple, toutes les heures) :
//   0 * * * *  php /chemin/vers/cron_job_import.php >> /dev/null 2>&1
//
// Chaque source n'est relue que si sa fréquence (en heures) est écoulée.
// Les offres dont la date limite est dépassée passent en « expirée ».
// ============================================================

// Sécurité : n'autoriser que l'exécution en CLI ou depuis localhost
if (php_sapi_name() !== 'cli' && ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    ph_status(403);
    ph_exit();
}



$pdo = getDB();
jobsEnsureTables($pdo);

$expired = jobsExpireOld($pdo);

$sources = $pdo->query("SELECT * FROM job_sources
                        WHERE actif = 1 AND type = 'rss'
                          AND (derniere_execution IS NULL
                               OR derniere_execution <= DATE_SUB(NOW(), INTERVAL frequence_heures HOUR))")
               ->fetchAll(PDO::FETCH_ASSOC);

$totalNew = 0;
foreach ($sources as $src) {
    $r = jobsImportSource($pdo, $src);
    $totalNew += (int)$r['nouvelles'];
    echo '[' . date('Y-m-d H:i:s') . '] ' . $src['nom'] . ' : ' . $r['message'] . PHP_EOL;
}

echo '[' . date('Y-m-d H:i:s') . '] Terminé : ' . count($sources) . ' source(s) lue(s), '
   . $totalNew . ' nouvelle(s) offre(s), ' . $expired . ' offre(s) expirée(s).' . PHP_EOL;
