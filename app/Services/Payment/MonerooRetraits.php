<?php

namespace App\Services\Payment;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * D-060 — Retraits (payouts) Moneroo, d'après https://docs.moneroo.io/payouts :
 *  - POST /v1/payouts/initialize { amount (entier), currency, description, method, customer {email, first_name, last_name}, metadata (texte), recipient {msisdn} }
 *    réponse 2xx { success, message, data: { id } } (201 ou 200 : tout code 2xx avec un identifiant vaut réussite) ;
 *  - GET /v1/payouts/{id}/verify → data.status (initiated, pending, success, failed), data.disburse.failure_message, method, gateway…
 * Jamais d'exception : chaque appel rend un tableau avec, en cas d'échec, une erreur technique détaillée (code HTTP, message et erreurs de
 * Moneroo, erreur réseau) destinée à l'administration. La clé n'apparaît jamais dans ces messages.
 */
class MonerooRetraits
{
    public function __construct(private string $cle)
    {
    }

    /** @return array{ok:bool, http:int, id:?string, erreur:?string, brut:array} */
    public function initialiser(array $payload): array
    {
        try {
            $r = Http::withToken($this->cle)->acceptJson()->asJson()->connectTimeout(8)->timeout(30)
                ->post(self::base() . '/payouts/initialize', $payload);
        } catch (ConnectionException $e) {
            // Connexion jamais établie : rien n'est parti. Réponse qui n'arrive pas : Moneroo a peut-être accepté, on ne sait pas (D-096).
            $incertain = ! preg_match('/cURL error (5|6|7|35|60|77)\b/', $e->getMessage());

            return ['incertain' => $incertain, 'ok' => false, 'http' => 0, 'id' => null, 'erreur' => 'Moneroo injoignable (réseau) : ' . self::nettoyer($e->getMessage()), 'brut' => []];
        } catch (Throwable $e) {
            // Panne inconnue pendant l'envoi : dans le doute, le montant reste réservé (D-103).
            return ['incertain' => true, 'ok' => false, 'http' => 0, 'id' => null, 'erreur' => 'Appel à Moneroo impossible : ' . self::nettoyer($e->getMessage()), 'brut' => []];
        }
        $j = is_array($r->json()) ? $r->json() : [];
        $id = $j['data']['id'] ?? null;
        if ($r->successful() && is_scalar($id) && preg_match('/^[A-Za-z0-9_\-]{1,191}$/', (string) $id)) {
            return ['ok' => true, 'http' => $r->status(), 'id' => (string) $id, 'erreur' => null, 'brut' => $j];
        }

        return ['incertain' => $r->successful() || $r->serverError() || in_array($r->status(), [408, 409, 425], true), 'ok' => false, 'http' => $r->status(), 'id' => null, 'erreur' => self::erreur($r->status(), $j, $r->body()), 'brut' => $j];
    }

    /** @return array{ok:bool, http:int, statut:?string, data:array, erreur:?string} */
    public function verifier(string $id): array
    {
        if (! preg_match('/^[A-Za-z0-9_\-]{1,191}$/', $id)) {
            return ['ok' => false, 'http' => 0, 'statut' => null, 'data' => [], 'erreur' => 'Identifiant de retrait Moneroo invalide.'];
        }
        try {
            $r = Http::withToken($this->cle)->acceptJson()->connectTimeout(5)->timeout(15)
                ->get(self::base() . '/payouts/' . rawurlencode($id) . '/verify');
        } catch (Throwable $e) {
            return ['ok' => false, 'http' => 0, 'statut' => null, 'data' => [], 'erreur' => 'Moneroo injoignable (réseau) : ' . self::nettoyer($e->getMessage())];
        }
        $j = is_array($r->json()) ? $r->json() : [];
        $d = is_array($j['data'] ?? null) ? $j['data'] : [];
        if ($r->status() === 200 && isset($d['status'])) {
            return ['ok' => true, 'http' => 200, 'statut' => strtolower((string) $d['status']), 'data' => $d, 'erreur' => null];
        }

        return ['ok' => false, 'http' => $r->status(), 'statut' => null, 'data' => [], 'erreur' => self::erreur($r->status(), $j, $r->body())];
    }

    /** Motif d'échec d'un retrait lu dans la réponse /verify (message de l'opérateur en priorité). */
    public static function motif(array $d): ?string
    {
        $b = is_array($d['disburse'] ?? null) ? $d['disburse'] : [];
        foreach ([$b['failure_message'] ?? null, $b['gateway']['transaction_failure_message'] ?? null, $d['failure_message'] ?? null] as $m) {
            if (is_string($m) && trim($m) !== '') {
                $code = trim((string) ($b['failure_error_code'] ?? ''));

                return mb_substr(trim($m) . ($code !== '' ? ' (code ' . $code . ')' : ''), 0, 250);
            }
        }

        return null;
    }

    /** « HTTP 422 · The method field is invalid. · recipient.msisdn : … » */
    public static function erreur(int $http, array $j, string $corps = ''): string
    {
        $parts = ['HTTP ' . $http . ' (' . self::sensHttp($http) . ')'];
        if (! empty($j['message']) && is_string($j['message'])) {
            $parts[] = trim($j['message']);
        }
        $errs = $j['errors'] ?? null;
        if (is_array($errs)) {
            $det = [];
            foreach ($errs as $k => $v) {
                if (is_array($v)) {
                    $msg = isset($v['message']) && is_string($v['message']) ? $v['message'] . (isset($v['hint']) && is_string($v['hint']) ? ' — ' . $v['hint'] : '')
                        : implode(' ', array_filter(array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $v)));
                    $det[] = (is_string($k) ? $k . ' : ' : '') . $msg;
                } elseif (is_scalar($v)) {
                    $det[] = (is_string($k) ? $k . ' : ' : '') . $v;
                }
            }
            if ($det !== []) {
                $parts[] = implode(' ; ', $det);
            }
        }
        if (count($parts) === 1 && trim($corps) !== '') {
            $parts[] = 'Réponse : ' . mb_substr(trim(strip_tags($corps)), 0, 300);
        }

        return self::nettoyer(implode(' · ', $parts));
    }

    private static function sensHttp(int $c): string
    {
        return match (true) {
            $c === 400 => 'paramètres manquants ou mal formés',
            $c === 401 => 'clé API refusée : vérifier la clé du mode choisi',
            $c === 403 => 'accès refusé : retraits non activés sur ce compte Moneroo ?',
            $c === 404 => 'introuvable',
            $c === 422 => 'paramètres refusés par Moneroo',
            $c === 429 => 'trop de requêtes, réessayer dans une minute',
            $c >= 500 => 'erreur chez Moneroo',
            default => 'réponse inattendue',
        };
    }

    /** Retire d'un message tout ce qui ressemble à une clé ou à un en-tête d'autorisation. */
    private static function nettoyer(string $m): string
    {
        $m = preg_replace('/Bearer\s+\S+/i', 'Bearer ***', $m) ?? $m;
        $m = preg_replace('/\b(pvk|sk|pk)_[A-Za-z0-9_\-]{6,}/', '***', $m) ?? $m;

        return mb_substr($m, 0, 900);
    }

    private static function base(): string
    {
        return rtrim((string) config('portfoliohub.moneroo.base_url', 'https://api.moneroo.io/v1'), '/');
    }
}
