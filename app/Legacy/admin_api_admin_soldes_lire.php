<?php
// GET /api/admin/soldes?passerelle=pawapay&mode=live : solde lu maintenant chez le prestataire (D-101), jamais gardé en mémoire.
use App\Services\Payment\SoldesPasserelles;

ph_header('Content-Type: application/json');
ph_header('Cache-Control: no-store, private');
$p = is_string($_GET['passerelle'] ?? null) ? $_GET['passerelle'] : '';
$m = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
echo json_encode(['success' => true, 'solde' => SoldesPasserelles::lire($p, $m)], JSON_UNESCAPED_UNICODE);
