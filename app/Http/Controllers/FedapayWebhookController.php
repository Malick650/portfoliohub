<?php

namespace App\Http\Controllers;

use App\Services\JournalSecurite;
use App\Services\Payment\Passerelles;
use App\Services\Payment\PaymentService;
use App\Support\SecretVault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Message de FedaPay (D-146) : en-tête X-FEDAPAY-SIGNATURE « t=…,s=… », s = HMAC-SHA256 de « t.corps » avec la clé de signature du point d'accès.
 * Une clé par environnement : celle qui correspond dit si c'est un paiement réel ou d'essai. Le contenu n'est jamais cru : seul le numéro est gardé,
 * puis le paiement est relu chez FedaPay.
 */
class FedapayWebhookController extends Controller
{
    private const TOLERANCE = 300;

    public function __invoke(Request $request, PaymentService $payments)
    {
        $moyen = Passerelles::moyen('fedapay');
        $cles = $moyen ? array_filter(['fpl_' => SecretVault::decrypt($moyen->signature_live ?? null), 'fps_' => SecretVault::decrypt($moyen->signature_sandbox ?? null)]) : [];
        if ($cles === []) {
            return response('Webhook non configuré', 503);
        }
        $corps = $request->getContent();
        $prefixe = self::signataire((string) $request->header('X-FEDAPAY-SIGNATURE'), $corps, $cles);
        if ($prefixe === null) {
            JournalSecurite::noter('webhook_faux', 3, 'signature de paiement FedaPay invalide');

            return response('Signature invalide', 403);
        }
        $j = json_decode($corps, true);
        $nom = is_array($j) ? (string) ($j['name'] ?? $j['type'] ?? '') : '';
        $id = is_array($j) ? ($j['entity']['id'] ?? $j['object_id'] ?? null) : null;
        if (str_starts_with($nom, 'transaction.') && is_scalar($id) && preg_match('/^\d{1,18}$/D', (string) $id)) {
            try {
                $payments->verifyFromWebhook($prefixe . $id);
            } catch (Throwable $e) {
                Log::error('[webhook] Vérification FedaPay impossible : ' . $e->getMessage());

                return response('Erreur de traitement', 500);   // FedaPay réessaiera
            }
        }

        return response('OK', 200);
    }

    /** @param array<string,string> $cles  préfixe de référence => clé de signature */
    private static function signataire(string $entete, string $corps, array $cles): ?string
    {
        $t = null;
        $signatures = [];
        foreach (array_slice(explode(',', $entete), 0, 10) as $x) {
            [$k, $v] = array_pad(explode('=', trim($x), 2), 2, '');
            if ($k === 't' && ctype_digit($v)) {
                $t = $v;
            } elseif ($k === 's') {
                $signatures[] = strtolower($v);
            }
        }
        if ($t === null || abs(time() - (int) $t) > self::TOLERANCE) {
            return null;
        }
        foreach ($cles as $prefixe => $cle) {
            $attendu = hash_hmac('sha256', $t . '.' . $corps, $cle);
            foreach ($signatures as $s) {
                if (hash_equals($attendu, $s)) {
                    return $prefixe;
                }
            }
        }

        return null;
    }
}
