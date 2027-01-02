<?php

namespace App\Services\Payment;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Paiement direct chez FedaPay (D-146), sur sa page sécurisée : aucun numéro ni carte ne passe par le site.
 * Mêmes entrées et mêmes sorties que MonerooClient : la réponse de FedaPay est traduite dans la forme lue par MonerooPaiement,
 * et passe donc par les mêmes contrôles (montant, monnaie, environnement, compte, achat).
 * Documentation : docs.fedapay.com (POST /transactions, POST /transactions/{id}/token, GET /transactions/{id}).
 */
final class FedapayClient
{
    private const BASES = ['live' => 'https://api.fedapay.com/v1', 'sandbox' => 'https://sandbox-api.fedapay.com/v1'];

    /** Statuts FedaPay → statuts du site. Un statut absent de cette liste ne valide jamais rien. */
    private const STATUTS = ['approved' => 'success', 'transferred' => 'success', 'approved_partially_refunded' => 'success', 'transferred_partially_refunded' => 'success',
        'declined' => 'failed', 'refunded' => 'failed', 'approved_refunded' => 'failed', 'transferred_refunded' => 'failed', 'canceled' => 'cancelled', 'cancelled' => 'cancelled', 'expired' => 'cancelled'];

    private const MOYENS = ['mtn' => 'MTN Mobile Money', 'mtn_open' => 'MTN Mobile Money', 'mtn_ci' => 'MTN Côte d’Ivoire', 'moov' => 'Moov Money', 'moov_tg' => 'Moov Togo', 'togocel' => 'Mixx by Yas (Togo)',
        'sbin' => 'Celtiis Cash', 'momo_test' => 'Paiement de test'];

    public function __construct(private string $cle, private bool $reel)
    {
    }

    /** @return array{id:string,checkout_url:string,raw:array} */
    public function initialize(array $p): array
    {
        if (strtoupper((string) $p['currency']) !== 'XOF') {
            throw new RuntimeException('FedaPay : seuls les prix en francs CFA (XOF) sont acceptés.');
        }
        $r = $this->http(30)->post($this->base() . '/transactions', [
            'description' => mb_substr((string) $p['description'], 0, 200), 'amount' => (int) $p['amount'], 'currency' => ['iso' => 'XOF'], 'callback_url' => $p['return_url'],
            'merchant_reference' => 'je-' . strtolower((string) Str::ulid()), 'custom_metadata' => $p['metadata'],
            'customer' => ['firstname' => $p['customer']['first_name'], 'lastname' => $p['customer']['last_name'], 'email' => $p['customer']['email']],
        ]);
        if (! in_array($r->status(), [200, 201], true)) {
            throw new RuntimeException('FedaPay création HTTP ' . $r->status());
        }
        $t = self::ouvrir($r->json());
        $id = (string) ($t['id'] ?? '');
        if (! preg_match('/^\d{1,18}$/D', $id) || (int) ($t['amount'] ?? -1) !== (int) $p['amount']) {
            throw new RuntimeException('Réponse FedaPay invalide.');
        }
        $r = $this->http(20)->post($this->base() . '/transactions/' . $id . '/token');
        $url = (string) ($r->json('url') ?? '');
        if (! $r->successful() || ! Passerelles::lienSur($url)) {
            throw new RuntimeException('FedaPay lien de paiement HTTP ' . $r->status());
        }

        return ['id' => $this->prefixe() . $id, 'checkout_url' => $url, 'raw' => $t];
    }

    /** @return array{status:string,data:array} */
    public function verify(string $reference): array
    {
        if (! preg_match('/^(fp[ls]_)(\d{1,18})$/D', $reference, $m) || $m[1] !== $this->prefixe()) {
            throw new RuntimeException('Référence FedaPay invalide pour ce mode.');
        }
        $r = $this->http(8)->get($this->base() . '/transactions/' . $m[2]);
        if ($r->status() !== 200) {
            throw new RuntimeException('FedaPay lecture HTTP ' . $r->status());
        }
        $t = self::ouvrir($r->json());
        if ((string) ($t['id'] ?? '') !== $m[2]) {
            throw new RuntimeException('FedaPay a renvoyé une autre transaction que celle demandée.');
        }
        $d = $this->traduire($t, $reference);

        return ['status' => $d['status'], 'data' => $d];
    }

    private function traduire(array $t, string $reference): array
    {
        $mode = is_string($t['mode'] ?? null) ? strtolower(trim($t['mode'])) : '';
        $brut = strtolower((string) ($t['status'] ?? ''));
        $statut = $brut === 'pending' ? ($mode === '' ? 'initiated' : 'pending') : (self::STATUTS[$brut] ?? 'inconnu');
        $devise = $this->devise($t);
        $tel = $t['metadata']['paid_phone_number'] ?? null;
        $tel = is_array($tel) ? ($tel['number'] ?? null) : $tel;

        return [
            'id' => $reference, 'status' => $statut, 'environment' => $this->reel ? 'live' : 'sandbox', 'amount' => $t['amount'] ?? null, 'currency' => $devise,
            'initiated_at' => $t['created_at'] ?? null, 'metadata' => is_array($t['custom_metadata'] ?? null) ? $t['custom_metadata'] : [],
            'capture' => [
                'amount' => $t['amount'] ?? null, 'currency' => $devise, 'phone_number' => is_scalar($tel) ? (string) $tel : null,
                'failure_message' => $statut === 'failed' ? ($t['last_error_code'] ?? ($brut === 'declined' ? 'declined' : $brut)) : null,
                'metadata' => ['amount_debited' => $mode === '' ? null : ($t['amount_debited'] ?? null)],
                'method' => $mode === '' ? null : ['short_code' => $mode, 'name' => self::MOYENS[$mode] ?? MonerooPaiement::libelleDepuisCode($mode)],
                'gateway' => ['name' => 'FedaPay', 'short_code' => 'fedapay', 'transaction_id' => $t['reference'] ?? null, 'transaction_status' => $brut],
            ],
        ];
    }

    /** Code de la monnaie. FedaPay ne donne que son numéro : il est demandé une fois puis gardé. Illisible = rien n'est validé. */
    private function devise(array $t): string
    {
        $c = is_array($t['currency'] ?? null) ? ($t['currency']['code'] ?? $t['currency']['iso'] ?? null) : null;
        $id = $t['currency_id'] ?? null;
        if (! is_string($c) && is_numeric($id) && (int) $id > 0) {
            $cle = 'ph-fedapay-devise:' . $this->prefixe() . (int) $id;
            $c = Cache::get($cle);
            if (! is_string($c)) {
                $r = $this->http(8)->get($this->base() . '/currencies/' . (int) $id);
                $j = $r->status() === 200 ? $r->json() : null;
                $j = is_array($j) ? ($j['v1/currency'] ?? $j['currency'] ?? $j) : [];
                $c = is_string($j['code'] ?? null) ? $j['code'] : ($j['iso'] ?? null);
                if (is_string($c) && preg_match('/^[A-Z]{3}$/D', $c)) {
                    Cache::put($cle, $c, now()->addDays(30));
                }
            }
        }
        if (! is_string($c) || ! preg_match('/^[A-Z]{3}$/D', $c)) {
            throw new RuntimeException('FedaPay : monnaie du paiement illisible.');
        }

        return $c;
    }

    /** L'objet est parfois rangé sous « v1/transaction », parfois donné directement. */
    private static function ouvrir(mixed $j): array
    {
        $t = is_array($j) ? ($j['v1/transaction'] ?? $j['transaction'] ?? $j) : null;

        return is_array($t) ? $t : throw new RuntimeException('Réponse FedaPay illisible.');
    }

    private function http(int $delai): PendingRequest
    {
        return Http::withToken($this->cle)->acceptJson()->asJson()->connectTimeout(5)->timeout($delai)->withOptions(['allow_redirects' => false]);
    }

    private function base(): string
    {
        return self::BASES[$this->reel ? 'live' : 'sandbox'];
    }

    private function prefixe(): string
    {
        return $this->reel ? 'fpl_' : 'fps_';
    }
}
