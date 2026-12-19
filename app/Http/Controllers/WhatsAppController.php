<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Opportunites\WhatsApp\WhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Réception des offres transférées au WhatsApp de l'administrateur (§ 12.3). Aucune réponse n'est jamais envoyée à l'expéditeur.
 *  POST /interne/whatsapp/message   pont Node (passerelle « qr ») : X-Pont-Signature = HMAC-SHA256 du corps, 127.0.0.1 seulement
 *  POST /interne/whatsapp/etat      pont Node : QR, connexion, battement (mêmes contrôles)
 *  GET  /webhooks/whatsapp          vérification de l'abonnement WhatsApp Cloud (jeton défini dans l'administration)
 *  POST /webhooks/whatsapp          WhatsApp Cloud : X-Hub-Signature-256 vérifiée avec le secret de l'application
 */
final class WhatsAppController extends Controller
{
    public function pontMessage(Request $request): JsonResponse
    {
        if (! $this->pontAutorise($request)) {
            return response()->json(['ok' => false], 403);
        }
        $r = WhatsApp::recevoir((array) json_decode($request->getContent(), true));

        return response()->json(['ok' => $r['id'] !== null, 'statut' => $r['statut']]);
    }

    public function pontEtat(Request $request): JsonResponse
    {
        if (! $this->pontAutorise($request)) {
            return response()->json(['ok' => false], 403);
        }
        WhatsApp::majEtat((array) json_decode($request->getContent(), true));

        return response()->json(['ok' => true, 'commande' => WhatsApp::commandePont()]);
    }

    public function cloudVerifier(Request $request): Response
    {
        $jeton = WhatsApp::secret('cloud_jeton_verification');
        if ($request->query('hub_mode') === 'subscribe' && $jeton !== '' && hash_equals($jeton, (string) $request->query('hub_verify_token', ''))) {
            return response((string) preg_replace('/[^0-9A-Za-z_\-]/', '', (string) $request->query('hub_challenge', '')), 200)->header('Content-Type', 'text/plain');
        }

        return response('', 403);
    }

    public function cloudRecevoir(Request $request): JsonResponse
    {
        $corps = $request->getContent();
        if (! WhatsApp::signatureValide($corps, (string) $request->header('X-Hub-Signature-256', ''), WhatsApp::secret('cloud_secret_app'))) {
            return response()->json(['ok' => false], 403);
        }
        $n = 0;
        foreach (WhatsApp::depuisCloud((array) json_decode($corps, true)) as $m) {
            $n += WhatsApp::recevoir($m)['statut'] === 'recu' ? 1 : 0;
        }

        return response()->json(['ok' => true, 'recus' => $n]);
    }

    private function pontAutorise(Request $request): bool
    {
        // le pont tourne sur le même serveur ; si l'hébergeur le fait passer par une autre adresse, elle est ajoutée dans le réglage « whatsapp_pont_ips »
        $ips = array_filter(array_map('trim', explode(',', (string) \App\Services\Opportunites\Noyau\Reglages::get('whatsapp_pont_ips', ''))));

        return in_array((string) $request->server('REMOTE_ADDR'), ['127.0.0.1', '::1', ...$ips], true)
            && WhatsApp::signatureValide($request->getContent(), (string) $request->header('X-Pont-Signature', ''), WhatsApp::secret('pont_secret'));
    }
}
