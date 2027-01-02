<?php
// api/admin/notifications/count — pastilles et alertes : chaque administrateur n'apprend que ce qui le concerne (D-152).
use App\Support\Admin\Droits;
use App\Support\Paiement\PaiementNotifs;
use Illuminate\Support\Facades\DB;

ph_header('Content-Type: application/json');
$moi = auth()->user();
if (! Droits::peut('dashboard', $moi) && ! Droits::peut('support', $moi) && ! Droits::peut('payment-history', $moi)) {
    ph_status(403);
    echo json_encode(['error' => 'Accès refusé', 'code' => 403]);
    ph_exit();
}
$r = ['total' => 0, 'support' => 0, 'payments' => 0];
try {
    $alertes = Droits::alertes($moi);
    if (Droits::peut('support', $moi)) {
        // Pastille « Support » du menu : une discussion compte pour 1, quel que soit son nombre de messages
        $r['support'] = (int) DB::table('support_messages as sm')->join('users as u', 'u.id', '=', 'sm.user_id')->where('sm.sender', 'user')->where('sm.is_read', 0)->distinct()->count('sm.user_id');
        $r['total'] += in_array('support', $alertes, true) ? (int) DB::table('support_messages')->where('sender', 'user')->where('is_read', 0)->count() : 0;
    }
    if (in_array('paiements', $alertes, true)) {
        $r['payments'] = (int) DB::table('admin_payment_notifications')->where('is_read', 0)->count();
        $r['total'] += $r['payments'];
        $r['dernier'] = PaiementNotifs::dernierAdmin();
    }
} catch (Exception $e) {
    report($e);
}
echo json_encode($r);
