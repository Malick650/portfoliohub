<?php

namespace App\Services\Payment;

use App\Models\MoyenPaiement;
use App\Support\SecretVault;

/**
 * Qui encaisse les paiements du site (D-146) : Moneroo, ou FedaPay en direct.
 * La passerelle et l'environnement d'un paiement FedaPay sont écrits dans sa référence (« fpl_123 » réel, « fps_123 » essai) : un paiement
 * est donc toujours relu chez celui qui l'a encaissé, même quand l'administrateur a changé de passerelle depuis.
 */
final class Passerelles
{
    public const NOMS = ['moneroo' => 'Moneroo', 'fedapay' => 'FedaPay'];

    /** Passerelle d'un paiement, d'après sa référence. */
    public static function de(?string $reference): string
    {
        return preg_match('/^fp[ls]_\d{1,18}$/D', (string) $reference) ? 'fedapay' : 'moneroo';
    }

    public static function nom(?string $reference): string
    {
        return self::NOMS[self::de($reference)];
    }

    /** Une ligne d'avant la colonne « passerelle » est toujours Moneroo. */
    public static function duMoyen(object $moyen): string
    {
        $p = (string) ($moyen->passerelle ?? '');

        return isset(self::NOMS[$p]) ? $p : 'moneroo';
    }

    /** Moyen de paiement d'une passerelle : celui qui encaisse d'abord, sinon celui qui est gardé (la clé sert encore à relire et à retirer). */
    public static function moyen(string $passerelle): ?MoyenPaiement
    {
        return MoyenPaiement::query()->orderBy('id')->get()->filter(fn ($m) => self::duMoyen($m) === $passerelle)->sortByDesc(fn ($m) => (int) $m->active)->first();
    }

    public static function cle(object $moyen, bool $reel): ?string
    {
        return SecretVault::decrypt($reel ? ($moyen->cle_live ?? null) : ($moyen->cle_sandbox ?? null)) ?: null;
    }

    public static function client(string $passerelle, string $cle, bool $reel): MonerooClient|FedapayClient
    {
        return $passerelle === 'fedapay' ? new FedapayClient($cle, $reel) : new MonerooClient($cle);
    }

    /** Adresse de paiement acceptable : https, sur le domaine du prestataire. */
    public static function lienSur(string $url): bool
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_starts_with($url, 'https://') && preg_match('/(^|\.)(moneroo\.io|fedapay\.com)$/D', $h) === 1;
    }
}
