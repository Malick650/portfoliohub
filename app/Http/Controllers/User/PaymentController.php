<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    private const GENERIC = 'Une erreur est survenue. Veuillez réessayer ou contacter le support si le problème persiste.';

    public function __construct(private PaymentService $payments)
    {
    }

    public function initSubscription(Request $request)
    {
        $planId = (int) $request->json('plan_id', 0);
        if ($planId <= 0) {
            return response()->json(['success' => false, 'message' => 'plan_id manquant.']);
        }

        return $this->run(fn () => $this->payments->initSubscription($request->user(), $planId, $this->retour($request), (bool) $request->json('fenetre', false), (bool) $request->json('application', false)));
    }

    public function verifySubscription(Request $request)
    {
        return $this->verifyKind($request, 'abonnement');
    }

    public function initPortfolio(Request $request)
    {
        return $this->initItem($request, 'portfolio', (int) $request->json('portfolio_id', 0), (string) $request->json('portfolio_slug', ''));
    }

    public function verifyPortfolio(Request $request)
    {
        return $this->verifyKind($request, 'portfolio');
    }

    public function initCv(Request $request)
    {
        return $this->initItem($request, 'cv', (int) $request->json('cv_id', 0), (string) $request->json('cv_slug', ''));
    }

    /** Achat d'un service à l'unité (D-144) : seul le nom du service vient du navigateur. */
    public function initService(Request $request)
    {
        return $this->run(fn () => $this->payments->initService($request->user(), (string) $request->json('service', ''), (string) $request->ip(), $this->retour($request), (bool) $request->json('fenetre', false), (bool) $request->json('application', false)));
    }

    public function verifyCv(Request $request)
    {
        return $this->verifyKind($request, 'cv');
    }

    /** Fenêtre de paiement fermée par le client : le paiement non abouti est marqué « Annulé ». */
    public function abandonSubscription(Request $request)
    {
        return $this->abandonKind($request, 'abonnement');
    }

    public function abandonPortfolio(Request $request)
    {
        return $this->abandonKind($request, 'portfolio');
    }

    public function abandonCv(Request $request)
    {
        return $this->abandonKind($request, 'cv');
    }

    private function abandonKind(Request $request, string $kind)
    {
        $ref = trim((string) $request->json('transaction_ref', ''));
        if ($ref === '') {
            return response()->json(['success' => false, 'message' => 'Paramètres manquants.']);
        }

        return $this->run(fn () => $this->payments->abandonner($kind, $ref, $request->user()->id, (bool) $request->json('si_non_commence', false)));
    }

    private function initItem(Request $request, string $kind, int $id, string $slug)
    {
        $slug = trim($slug);
        if ($id <= 0 || ! preg_match('/^[A-Za-z0-9_\-]{1,120}$/', $slug)) {
            return response()->json(['success' => false, 'message' => 'Paramètres manquants.']);
        }

        return $this->run(fn () => $this->payments->initItem($request->user(), $kind, $id, $slug, (string) $request->ip(), $this->retour($request), (bool) $request->json('fenetre', false), (bool) $request->json('application', false)));
    }

    private function verifyKind(Request $request, string $kind)
    {
        $ref = trim((string) $request->json('transaction_ref', ''));
        if ($ref === '') {
            return response()->json(['success' => false, 'message' => 'Paramètres manquants.']);
        }

        return $this->run(fn () => $this->payments->verify($kind, $ref, $request->user()->id));
    }

    /** Page d'origine envoyée par le navigateur (validée ensuite : adresse interne seulement, D-059). */
    private function retour(Request $request): ?string
    {
        $r = $request->json('retour');

        return is_string($r) ? mb_substr($r, 0, 600) : null;
    }

    private function run(callable $fn)
    {
        try {
            return response()->json($fn());
        } catch (Throwable $e) {
            Log::error('[paiement] ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => self::GENERIC], 500);
        }
    }
}
