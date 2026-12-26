<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-059 — Empreinte des paiements pour l'administration en direct (historique des paiements, tableau de bord) :
 * dès qu'un paiement est initié, passe « en cours », réussit ou échoue, l'empreinte change et la page rafraîchit
 * ses zones sans rechargement (PH_LIVE.swap). Aucune donnée de paiement dans la réponse : seulement l'empreinte.
 */
class PaiementsLiveController extends Controller
{
    public function version()
    {
        \App\Services\Payment\PaymentService::programmerBalayage();
        $parts = [];
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            $parts[$t] = DB::table($t)->selectRaw('COUNT(*) AS n, COALESCE(MAX(id), 0) AS m, MAX(updated_at) AS u')->first();
            $parts[$t . ':statuts'] = DB::table($t)->where('created_at', '>=', now()->subDays(2))->orderBy('id')
                ->get(Schema::hasColumn($t, 'moneroo_statut') ? ['id', 'statut', 'moneroo_statut'] : ['id', 'statut'])->all();
        }

        return response()->json(['success' => true, 'v' => md5(json_encode($parts))])->header('Cache-Control', 'no-store');
    }
}
