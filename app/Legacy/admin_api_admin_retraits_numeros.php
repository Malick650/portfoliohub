<?php
// POST /api/admin/retraits/numeros { id } : retire un numéro de retrait enregistré par l'administrateur connecté (D-095).
use App\Services\Payment\NumerosRetrait;

$entree = json_decode(file_get_contents('php://input'), true) ?? [];
requireCsrfToken($entree['csrf_token'] ?? null);
$admin = (int) ($_SESSION['user_id'] ?? 0);
$ok = NumerosRetrait::supprimer($admin, (int) ($entree['id'] ?? 0));
ph_header('Content-Type: application/json');
echo json_encode(['success' => $ok, 'message' => $ok ? 'Numéro retiré.' : 'Ce numéro n\'existe plus.', 'numeros' => NumerosRetrait::liste($admin)], JSON_UNESCAPED_UNICODE);
