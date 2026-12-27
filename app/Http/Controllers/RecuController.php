<?php

namespace App\Http\Controllers;

use App\Services\Payment\Recu;
use Illuminate\Http\Request;

/** Reçus de paiement : téléchargement (le payeur, ou l'administrateur qui a droit à l'historique) et contrôle public d'un code. */
class RecuController extends Controller
{
    public function telecharger(Request $request, string $kind, int $id)
    {
        $u = $request->user();
        $r = Recu::lire($kind, $id);
        abort_if($r === null, 404);
        if (! in_array((int) $u->id, [$r['user_id'], $r['collab_user_id']], true)) {
            $perms = (int) $u->role === 0 ? $u->permissions()->pluck('permission') : null;
            if ($perms === null || ($perms->isNotEmpty() && ! $perms->contains('payment-history'))) {
                \App\Services\JournalSecurite::noter('recu_interdit', 2, 'reçu d’un autre compte');
                abort(404);
            }
        }

        return response(Recu::pdf($r), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="Recu-' . $r['numero'] . '.pdf"',
            'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }

    public function verifier(string $code)
    {
        $r = Recu::verifier($code);

        return response()->view('public.recu', ['r' => $r, 'code' => mb_substr($code, 0, 40)], $r === null ? 404 : 200)->withHeaders(['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'private, no-store']);
    }
}
