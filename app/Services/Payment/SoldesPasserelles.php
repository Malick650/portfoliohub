<?php

namespace App\Services\Payment;

use App\Models\Setting;
use App\Support\SecretVault;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Soldes lus chez chaque passerelle (D-101). Lecture seule, jamais gardée en mémoire : le montant affiché est celui de la réponse
 * du prestataire, chiffre pour chiffre. Lecture impossible = message, jamais 0 ni un ancien montant.
 *  - FedaPay : GET /v1/balances (docs.fedapay.com), un solde par moyen de paiement ;
 *  - PawaPay : GET /v2/wallet-balances (docs.pawapay.io), un portefeuille par pays et par monnaie ;
 *  - KKiaPay, PayDunya, Moneroo : aucune lecture de solde documentée au 27/12/2026, la page renvoie vers leur site.
 * Clés chiffrées (SecretVault) dans les réglages, une par passerelle et par mode.
 */
final class SoldesPasserelles
{
    public const MODES = ['live', 'sandbox'];

    /** Passerelles par lesquelles le site sait envoyer un retrait (D-156). Une autre n'entre ici qu'une fois son envoi programmé et vérifié. */
    public const RETRAITS = ['moneroo'];

    /** @var array<string,array{nom:string,direct:bool,console:string,note:string,cle?:string,page?:array<string,string>}> */
    public const LISTE = [
        'pawapay' => ['nom' => 'PawaPay', 'direct' => true, 'console' => 'https://dashboard.pawapay.io/', 'note' => 'Chaque portefeuille sert aux retraits de son pays.',
            'cle' => 'Jeton d’API (API token)', 'page' => ['live' => 'https://dashboard.pawapay.io/', 'sandbox' => 'https://dashboard.sandbox.pawapay.io/']],
        'fedapay' => ['nom' => 'FedaPay', 'direct' => true, 'console' => 'https://live.fedapay.com/', 'note' => '',
            'cle' => 'Clé secrète (sk_…)', 'page' => ['live' => 'https://live.fedapay.com/', 'sandbox' => 'https://sandbox.fedapay.com/']],
        'kkiapay' => ['nom' => 'KKiaPay', 'direct' => false, 'console' => 'https://app.kkiapay.me/', 'note' => 'KKiaPay ne donne pas ce montant aux autres sites.'],
        'paydunya' => ['nom' => 'PayDunya', 'direct' => false, 'console' => 'https://paydunya.com/', 'note' => 'Lecture directe pas encore possible ici.'],
        'moneroo' => ['nom' => 'Moneroo', 'direct' => false, 'console' => 'https://app.moneroo.io/', 'note' => 'Moneroo relie les passerelles : l’argent est chez elles.'],
    ];

    private const API = [
        'pawapay' => ['live' => 'https://api.pawapay.io', 'sandbox' => 'https://api.sandbox.pawapay.io'],
        'fedapay' => ['live' => 'https://api.fedapay.com', 'sandbox' => 'https://sandbox-api.fedapay.com'],
    ];

    private const PAYS = ['BEN' => 'Bénin', 'BFA' => 'Burkina Faso', 'CMR' => 'Cameroun', 'CIV' => 'Côte d’Ivoire', 'COD' => 'RD Congo', 'COG' => 'Congo', 'ETH' => 'Éthiopie',
        'GAB' => 'Gabon', 'GHA' => 'Ghana', 'KEN' => 'Kenya', 'LSO' => 'Lesotho', 'MWI' => 'Malawi', 'MOZ' => 'Mozambique', 'NGA' => 'Nigeria', 'RWA' => 'Rwanda', 'SEN' => 'Sénégal',
        'SLE' => 'Sierra Leone', 'TZA' => 'Tanzanie', 'UGA' => 'Ouganda', 'ZMB' => 'Zambie', 'MLI' => 'Mali', 'NER' => 'Niger', 'TGO' => 'Togo'];

    /** Lit le solde maintenant. @return array{etat:string,lignes:list<array>,total:?string,message:string,lu_le:string} */
    public static function lire(string $passerelle, string $mode): array
    {
        if (! (self::LISTE[$passerelle]['direct'] ?? false) || ! in_array($mode, self::MODES, true)) {
            return self::resultat('indisponible', 'Ce solde ne peut pas être lu ici.');
        }
        $garde = (string) Setting::value(self::reglage($passerelle, $mode), '');
        if ($garde === '') {
            return self::resultat('cle', $mode === 'live' ? 'Reliez votre compte pour voir son solde.' : 'Reliez votre compte d’essai pour voir son solde.');
        }
        $cle = (string) SecretVault::decrypt($garde);

        return $cle === '' ? self::resultat('erreur', 'La clé enregistrée ne peut plus être lue. Enregistrez-la à nouveau.') : self::avecCle($passerelle, $mode, $cle);
    }

    public static function aCle(string $passerelle, string $mode): bool
    {
        return (string) Setting::value(self::reglage($passerelle, $mode), '') !== '';
    }

    /** N'enregistre la clé que si le prestataire répond avec un vrai solde. @return array{success:bool,message:string} */
    public static function enregistrerCle(string $passerelle, string $mode, string $cle): array
    {
        $cle = trim($cle);
        $nom = self::LISTE[$passerelle]['nom'] ?? '';
        if (! (self::LISTE[$passerelle]['direct'] ?? false) || ! in_array($mode, self::MODES, true)) {
            return ['success' => false, 'message' => 'Passerelle inconnue.'];
        }
        if (strlen($cle) < 16 || strlen($cle) > 3000 || ! preg_match('/^[\x21-\x7E]+$/', $cle)) {
            return ['success' => false, 'message' => 'Cette clé n’est pas complète. Copiez-la en entier, sans espace.'];
        }
        if ($passerelle === 'fedapay' && ! str_starts_with($cle, 'sk_' . $mode . '_')) {
            return ['success' => false, 'message' => str_starts_with($cle, 'pk_') ? 'C’est la clé publique. Il faut la clé secrète, qui commence par sk_' . $mode . '_.'
                : 'La clé secrète FedaPay de ce mode commence par sk_' . $mode . '_.'];
        }
        $lu = self::avecCle($passerelle, $mode, $cle);
        if ($lu['etat'] !== 'ok') {
            return ['success' => false, 'message' => 'Clé non enregistrée. ' . $lu['message']];
        }
        Setting::put(self::reglage($passerelle, $mode), SecretVault::encrypt($cle));

        return ['success' => true, 'message' => $nom . ' est relié.'];
    }

    public static function retirerCle(string $passerelle, string $mode): bool
    {
        if (! isset(self::LISTE[$passerelle]) || ! in_array($mode, self::MODES, true) || ! self::aCle($passerelle, $mode)) {
            return false;
        }
        Setting::put(self::reglage($passerelle, $mode), null);

        return true;
    }

    private static function reglage(string $passerelle, string $mode): string
    {
        return 'solde_cle_' . $passerelle . '_' . $mode;
    }

    private static function avecCle(string $passerelle, string $mode, string $cle): array
    {
        try {
            $base = self::API[$passerelle][$mode];
            $lignes = $passerelle === 'pawapay' ? self::pawapay($base, $cle) : self::fedapay($base, $cle);
        } catch (ConnectionException) {
            return self::resultat('erreur', self::LISTE[$passerelle]['nom'] . ' ne répond pas. Réessayez dans un instant.');
        } catch (RuntimeException $e) {
            return self::resultat('erreur', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return self::resultat('erreur', 'Lecture impossible pour le moment.');
        }
        usort($lignes, fn ($a, $b) => [$a['nul'], $a['nom'], $a['devise']] <=> [$b['nul'], $b['nom'], $b['devise']]);

        return self::resultat('ok', '', $lignes, $passerelle === 'fedapay' ? self::total($lignes) : null);
    }

    private static function pawapay(string $base, string $cle): array
    {
        $liste = self::demander($base . '/v2/wallet-balances', $cle)->json('balances');
        self::exigerListe($liste);

        return array_map(function ($w) {
            $pays = is_string($w['country'] ?? null) ? $w['country'] : '';
            $op = is_string($w['provider'] ?? null) ? trim($w['provider']) : '';
            if (! is_string($w['currency'] ?? null) || ! preg_match('/^[A-Z]{3}$/', $w['currency'])) {
                self::illisible();
            }

            return self::ligne((self::PAYS[$pays] ?? $pays) . ($op !== '' ? ' (' . $op . ')' : ''), $w['balance'] ?? null, $w['currency']);
        }, $liste);
    }

    private static function fedapay(string $base, string $cle): array
    {
        $j = self::demander($base . '/v1/balances', $cle)->json();
        $liste = is_array($j) ? ($j['v1/balances'] ?? $j['balances'] ?? $j) : null;
        self::exigerListe($liste);
        $devises = [];

        return array_map(function ($b) use ($base, $cle, &$devises) {
            $id = is_int($b['currency_id'] ?? null) ? $b['currency_id'] : 0;
            $devises[$id] ??= $id > 0 ? self::deviseFedapay($base, $cle, $id) : '';
            $mode = is_string($b['mode'] ?? null) ? trim($b['mode']) : '';

            return self::ligne($mode !== '' ? self::moyen($mode) : 'Compte', $b['amount'] ?? null, $devises[$id]);
        }, $liste);
    }

    /** Monnaie d'un compte FedaPay, demandée à FedaPay ; vide si elle n'est pas donnée (le montant reste alors sans monnaie, et sans total). */
    private static function deviseFedapay(string $base, string $cle, int $id): string
    {
        try {
            $j = self::demander($base . '/v1/currencies/' . $id, $cle)->json();
            $c = $j['v1/currency']['code'] ?? $j['code'] ?? '';
        } catch (Throwable) {
            return '';
        }

        return is_string($c) && preg_match('/^[A-Z]{3}$/', $c) ? $c : '';
    }

    private static function demander(string $url, string $cle): Response
    {
        $r = Http::withToken($cle)->acceptJson()->connectTimeout(5)->timeout(12)->withOptions(['allow_redirects' => false])->get($url);
        if ($r->status() !== 200) {
            throw new RuntimeException(match (true) {
                $r->status() === 401 => 'Clé refusée (401). Vérifiez la clé et le mode choisi.',
                $r->status() === 403 => 'Accès refusé (403). Cette clé n’a pas le droit de lire le solde.',
                $r->status() === 429 => 'Trop de demandes (429). Réessayez dans une minute.',
                $r->serverError() => 'Panne chez le prestataire (' . $r->status() . '). Réessayez plus tard.',
                default => 'Réponse inattendue du prestataire (' . $r->status() . ').',
            });
        }

        return $r;
    }

    private static function exigerListe(mixed $liste): void
    {
        if (! is_array($liste) || ! array_is_list($liste) || $liste === []) {
            self::illisible();
        }
        foreach ($liste as $l) {
            is_array($l) || self::illisible();
        }
    }

    private static function illisible(): never
    {
        throw new RuntimeException('Le prestataire a répondu, mais sans solde lisible.');
    }

    /** Montant gardé en texte, sans calcul : aucun arrondi possible. */
    private static function ligne(string $nom, mixed $montant, string $devise): array
    {
        $m = is_int($montant) ? (string) $montant : (is_string($montant) ? trim($montant) : '');
        if (! preg_match('/^-?\d{1,15}(\.\d{1,8})?$/D', $m)) {
            self::illisible();
        }

        return ['nom' => $nom, 'montant' => $m, 'devise' => $devise, 'affiche' => self::ecrire($m), 'nul' => ! preg_match('/[1-9]/', $m)];
    }

    /** « 2976.97 » → « 2 976,97 » ; « 5000.00 » → « 5 000 ». */
    public static function ecrire(string $m): string
    {
        [$e, $d] = array_pad(explode('.', ltrim($m, '-'), 2), 2, '');
        $e = ltrim($e, '0') ?: '0';

        return (str_starts_with($m, '-') ? '−' : '') . preg_replace('/\B(?=(\d{3})+$)/', "\u{202f}", $e) . (trim($d, '0') !== '' ? ',' . $d : '');
    }

    /** Total seulement si toutes les lignes sont des nombres entiers dans la même monnaie connue. */
    private static function total(array $lignes): ?string
    {
        $devises = array_unique(array_column($lignes, 'devise'));
        if (count($devises) !== 1 || $devises[0] === '' || array_filter($lignes, fn ($l) => str_contains($l['montant'], '.'))) {
            return null;
        }

        return self::ecrire((string) array_sum(array_map(fn ($l) => (int) $l['montant'], $lignes)));
    }

    private static function moyen(string $m): string
    {
        return ['mtn' => 'MTN', 'mtn_open' => 'MTN', 'moov' => 'Moov', 'moov_tg' => 'Moov Togo', 'togocel' => 'Togocel', 'mtn_ci' => 'MTN Côte d’Ivoire', 'sbin' => 'Celtiis', 'card' => 'Carte bancaire'][strtolower($m)]
            ?? mb_substr(ucfirst(str_replace('_', ' ', $m)), 0, 40);
    }

    private static function resultat(string $etat, string $message, array $lignes = [], ?string $total = null): array
    {
        return ['etat' => $etat, 'message' => $message, 'lignes' => $lignes, 'total' => $total, 'lu_le' => now()->toIso8601String()];
    }
}
