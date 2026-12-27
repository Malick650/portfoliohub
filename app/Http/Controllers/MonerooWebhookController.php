<?php

namespace App\Http\Controllers;

use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use App\Support\Paiement\RetraitSuivi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Webhook Moneroo : en-tête X-Moneroo-Signature = HMAC-SHA256 hexadécimal du corps brut avec le secret de signature.
 * Le corps n'est jamais utilisé comme source de vérité : on récupère seulement l'identifiant du paiement,
 * puis on re-vérifie le statut directement auprès de l'API Moneroo.
 */
class MonerooWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments)
    {
        $secret = (string) config('portfoliohub.moneroo.webhook_secret');
        if ($secret === '') {
            Log::warning('[webhook] MONEROO_WEBHOOK_SECRET non configuré : requête refusée.');

            return response('Webhook non configuré', 503);
        }

        $body = $request->getContent();
        $expected = hash_hmac('sha256', $body, $secret);
        if (! hash_equals($expected, strtolower(trim((string) $request->header('X-Moneroo-Signature'))))) {
            \App\Services\JournalSecurite::noter('webhook_faux', 3, 'signature de paiement invalide');

            return response('Signature invalide', 403);
        }

        $payload = json_decode($body, true);
        $id = is_array($payload) ? (string) ($payload['data']['id'] ?? $payload['id'] ?? '') : '';
        $event = is_array($payload) ? (string) ($payload['event'] ?? '') : '';
        // D-060 : retraits « payout.* » : le contenu du webhook n'est pas cru, le retrait est relu chez Moneroo (GET /payouts/{id}/verify).
        if (str_starts_with($event, 'payout.')) {
            if (preg_match('/^[A-Za-z0-9_\-]{1,191}$/', $id)) {
                $retrait = Schema::hasTable('retraits') ? DB::table('retraits')->where('moneroo_payout_id', $id)->first() : null;
                $retrait ??= RetraitSuivi::rattacher($id);   // réponse perdue à la création : retrouvé par notre référence
                if ($retrait) {
                    $res = RetraitSuivi::verifier((array) $retrait);
                    if (! $res['success']) {
                        Log::error('[webhook] Retrait #' . $retrait->id . ' : ' . ($res['technique'] ?? ''));

                        return response('Erreur de traitement', 500); // Moneroo réessaiera
                    }
                }
            }

            return response('OK', 200);
        }
        // Les autres événements (hors paiements) ne nous concernent pas.
        if ($event !== '' && ! str_starts_with($event, 'payment.')) {
            return response('OK', 200);
        }
        if (preg_match('/^[A-Za-z0-9_\-]{1,191}$/', $id)) {
            try {
                $payments->verifyFromWebhook($id);
            } catch (Throwable $e) {
                Log::error('[webhook] Vérification impossible : ' . $e->getMessage());

                return response('Erreur de traitement', 500); // Moneroo réessaiera
            }
        }

        return response('OK', 200);
    }
}
