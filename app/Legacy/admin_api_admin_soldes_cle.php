<?php
// POST /api/admin/soldes/cle { action: enregistrer|retirer, passerelle, mode, cle } : super administrateur seulement (D-101).
use App\Services\JournalSecurite;
use App\Services\Payment\SoldesPasserelles;

ph_header('Content-Type: application/json');
if (! \App\Support\Admin\Droits::estSuper(request()->user())) {
    JournalSecurite::noter('admin_interdit', 2, 'clé de lecture des soldes');
    ph_status(403);
    echo json_encode(['success' => false, 'message' => 'Réservé au super administrateur.'], JSON_UNESCAPED_UNICODE);
    ph_exit();
}
$in = json_decode((string) file_get_contents('php://input'), true);
$t = static fn (string $n): string => is_array($in) && is_string($in[$n] ?? null) ? $in[$n] : '';
[$p, $m] = [$t('passerelle'), $t('mode')];
if ($t('action') === 'retirer') {
    $ok = SoldesPasserelles::retirerCle($p, $m);
    $r = ['success' => $ok, 'message' => $ok ? 'Clé retirée.' : 'Aucune clé à retirer.'];
} else {
    $r = SoldesPasserelles::enregistrerCle($p, $m, $t('cle'));
}
if ($r['success']) {
    JournalSecurite::noter('reglage', 1, 'Clé de lecture du solde ' . ($t('action') === 'retirer' ? 'retirée' : 'enregistrée') . ' : ' . $p . ' (' . $m . ')');
}
echo json_encode($r, JSON_UNESCAPED_UNICODE);
