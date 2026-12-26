<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Client de l'API Moneroo (TLS vérifié, délais courts, erreurs sans fuite de la clé). */
class MonerooClient
{
    public function __construct(private string $apiKey)
    {
    }

    /** @return array{id:string,checkout_url:string,raw:array} */
    public function initialize(array $payload): array
    {
        $r = Http::withToken($this->apiKey)->acceptJson()->asJson()->timeout(30)
            ->post(rtrim(config('portfoliohub.moneroo.base_url'), '/') . '/payments/initialize', $payload);

        if ($r->status() !== 201) {
            throw new RuntimeException('Moneroo initialize HTTP ' . $r->status());
        }
        $data = $r->json('data');
        if (! is_array($data) || empty($data['id']) || empty($data['checkout_url'])) {
            throw new RuntimeException('Réponse Moneroo invalide.');
        }
        $hote = strtolower((string) parse_url((string) $data['checkout_url'], PHP_URL_HOST));
        if (! str_starts_with((string) $data['checkout_url'], 'https://') || ($hote !== 'moneroo.io' && ! str_ends_with($hote, '.moneroo.io'))) {
            throw new RuntimeException('URL de paiement non sécurisée.');
        }

        return ['id' => (string) $data['id'], 'checkout_url' => (string) $data['checkout_url'], 'raw' => $data];
    }

    /** @return array{status:string,data:array} */
    public function verify(string $paymentId): array
    {
        if (! preg_match('/^[A-Za-z0-9_\-]{1,191}$/', $paymentId)) {
            throw new RuntimeException('Identifiant de paiement Moneroo invalide.');
        }
        // Délai court : le webhook doit répondre à Moneroo en moins de quelques secondes (sinon Moneroo relance, ce qui reste sans effet double).
        $r = Http::withToken($this->apiKey)->acceptJson()->connectTimeout(5)->timeout(10)
            ->get(rtrim(config('portfoliohub.moneroo.base_url'), '/') . '/payments/' . rawurlencode($paymentId) . '/verify');

        if ($r->status() !== 200) {
            throw new RuntimeException('Moneroo verify HTTP ' . $r->status());
        }
        $data = $r->json('data');
        if (! is_array($data)) {
            throw new RuntimeException('Réponse Moneroo invalide.');
        }

        return ['status' => (string) ($data['status'] ?? 'failed'), 'data' => is_array($data) ? $data : []];
    }
}
