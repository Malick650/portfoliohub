<?php

namespace App\Support\Paiement;

/**
 * D-095 — Réseaux de retrait Moneroo (docs.moneroo.io/payouts/available-methods), par pays : une seule liste pour l'écran et le serveur.
 * L'administrateur choisit un pays et un réseau, puis écrit son numéro comme il le compose : l'indicatif, la devise et le code Moneroo suivent.
 * Seuls les pays payés en francs CFA figurent ici : le solde du site est en XOF et Moneroo ne convertit pas (100 USD auraient compté pour 100 XOF).
 */
final class ReseauxRetrait
{
    public const ESSAI = 'moneroo_payout_demo';

    /** Pays => [nom, indicatif, devise, longueurs admises du numéro sans indicatif, exemple, réseaux code Moneroo => [nom, court, fond, encre]] */
    private const PAYS = [
        'BJ' => ['Bénin', '229', 'XOF', [10, 8], '01 97 12 34 56', ['mtn_bj' => 'mtn', 'moov_bj' => 'moov']],
        'CI' => ['Côte d\'Ivoire', '225', 'XOF', [10], '07 12 34 56 78', ['orange_ci' => 'orange', 'mtn_ci' => 'mtn', 'moov_ci' => 'moov', 'wave_ci' => 'wave', 'djamo_ci' => 'djamo']],
        'SN' => ['Sénégal', '221', 'XOF', [9], '77 123 45 67', ['orange_sn' => 'orange', 'wave_sn' => 'wave', 'freemoney_sn' => 'free', 'e_money_sn' => 'emoney', 'djamo_sn' => 'djamo']],
        'TG' => ['Togo', '228', 'XOF', [8], '90 12 34 56', ['togocel' => 'togocel', 'moov_tg' => 'moov']],
        'ML' => ['Mali', '223', 'XOF', [8], '76 12 34 56', ['orange_ml' => 'orange']],
        'CM' => ['Cameroun', '237', 'XAF', [9], '6 77 12 34 56', ['mtn_cm' => 'mtn', 'orange_cm' => 'orange', 'eu_mobile_cm' => 'eumobile']],
    ];

    private const RESEAUX = [
        'mtn' => ['MTN MoMo', 'MTN', '#ffcb05', '#1a1a1a'], 'moov' => ['Moov Money', 'Moov', '#0a62b0', '#ffffff'], 'orange' => ['Orange Money', 'OM', '#ff7900', '#1a1a1a'],
        'wave' => ['Wave', 'Wave', '#1dc3f2', '#0b2430'], 'djamo' => ['Djamo', 'Dj', '#5b2be0', '#ffffff'], 'free' => ['Free Money', 'Free', '#cd1e25', '#ffffff'],
        'emoney' => ['E-Money', 'EM', '#0b7a4b', '#ffffff'], 'togocel' => ['Togocel Money', 'TG', '#0f7a3d', '#ffffff'], 'eumobile' => ['EU Mobile Money', 'EU', '#173f8a', '#ffffff'],
    ];

    /** Liste pour l'écran. */
    public static function tous(): array
    {
        $r = [];
        foreach (self::PAYS as $c => [$nom, $ind, $dev, $lg, $ex, $res]) {
            $r[$c] = ['nom' => $nom, 'indicatif' => $ind, 'devise' => $dev, 'longueurs' => $lg, 'exemple' => $ex, 'reseaux' => []];
            foreach ($res as $code => $m) {
                [$n, $court, $fond, $encre] = self::RESEAUX[$m];
                $r[$c]['reseaux'][] = ['code' => $code, 'nom' => $n, 'court' => $court, 'fond' => $fond, 'encre' => $encre];
            }
        }

        return $r;
    }

    /** @return array{pays:string,nom_pays:string,indicatif:string,devise:string,longueurs:int[],exemple:string,nom:string}|null */
    public static function trouver(string $methode): ?array
    {
        foreach (self::PAYS as $c => [$nom, $ind, $dev, $lg, $ex, $res]) {
            if (isset($res[$methode])) {
                return ['pays' => $c, 'nom_pays' => $nom, 'indicatif' => $ind, 'devise' => $dev, 'longueurs' => $lg, 'exemple' => $ex, 'nom' => self::RESEAUX[$res[$methode]][0]];
            }
        }

        return null;
    }

    /**
     * Numéro écrit librement (« 01 97 12 34 56 », « +229 0197123456 », « 00229… ») → chiffres au format international, ou null s'il n'est pas du pays.
     */
    public static function numero(string $methode, string $saisi): ?string
    {
        $r = self::trouver($methode);
        if ($r === null) {
            return null;
        }
        $n = preg_replace('/\D+/', '', $saisi) ?? '';
        if (str_starts_with($n, '00')) {
            $n = substr($n, 2);
        }
        if (str_starts_with($n, $r['indicatif']) && in_array(strlen($n) - 3, $r['longueurs'], true)) {
            return $n;
        }

        return in_array(strlen($n), $r['longueurs'], true) ? $r['indicatif'] . $n : null;
    }

    /** « 2290197123456 » → « +229 01 •• •• •• 56 » : assez pour le reconnaître. */
    public static function masque(string $msisdn): string
    {
        return '+' . substr($msisdn, 0, 3) . ' ' . substr($msisdn, 3, 2) . ' •• •• ' . substr($msisdn, -2);
    }
}
