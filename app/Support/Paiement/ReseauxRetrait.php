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

    /**
     * Numéros d'essai publiés par les passerelles pour les RETRAITS (D-154) : code du réseau => [réussi, échoué, en attente].
     * Moneroo : docs.moneroo.io/payouts/testing. Les autres : docs.pawapay.io/v2/docs/test_numbers, tableau « Payout » (PawaPay relié à Moneroo en mode essai).
     * FedaPay et KKiaPay n'en publient pas pour les retraits.
     */
    public const ESSAIS = [
        self::ESSAI => ['4149518161', '4149518162', '4149518163'],
        'mtn_bj' => ['22951345789', '22951345119', '22951345129'],
        'moov_bj' => ['22995345789', '22995345219', '22995345279'],
        'mtn_ci' => ['2250503456789', '2250503456119', '2250503456129'],
        'orange_ci' => ['2250734567890', '2250734567110', '2250734567130'],
        'moov_ci' => ['2250103456789', '2250103456119', '2250103456139'],
        'freemoney_sn' => ['221763456789', '221763456119', '221763456129'],
        'orange_sn' => ['221773456789', '221773456119', '221773456139'],
        'mtn_cm' => ['237653456789', '237653456119', '237653456129'],
        'orange_cm' => ['237693456789', '237693456119', '237693456129'],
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

    /** « 2290197123456 » → « +229 01 97 12 34 56 » : le numéro entier, facile à relire avant d'envoyer de l'argent (D-153). */
    public static function lisible(string $msisdn): string
    {
        $n = preg_replace('/\D+/', '', $msisdn) ?? '';
        $ind = substr($n, 0, 3);
        $reste = substr($n, 3);
        if (! in_array($ind, array_column(self::PAYS, 1), true) || strlen($reste) < 8) {
            return $msisdn;
        }

        return '+' . $ind . ' ' . ($ind === '221' ? preg_replace('/^(\d{2})(\d{3})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $reste)
            : trim((strlen($reste) % 2 ? $reste[0] . ' ' : '') . implode(' ', str_split(substr($reste, strlen($reste) % 2), 2))));
    }

    /** Pastille du réseau : [nom, court, fond, encre, pays], ou null pour un code inconnu. @return array{nom:string,court:string,fond:string,encre:string,pays:string}|null */
    public static function pastille(string $methode): ?array
    {
        if ($methode === self::ESSAI) {
            return ['nom' => 'Test Moneroo', 'court' => 'Test', 'fond' => '#64748b', 'encre' => '#ffffff', 'pays' => ''];
        }
        foreach (self::PAYS as [$pays, , , , , $res]) {
            if (isset($res[$methode])) {
                [$nom, $court, $fond, $encre] = self::RESEAUX[$res[$methode]];

                return compact('nom', 'court', 'fond', 'encre', 'pays');
            }
        }

        return null;
    }

    /** « 2290197123456 » → « +229 01 •• •• •• 56 » : assez pour le reconnaître. */
    public static function masque(string $msisdn): string
    {
        return '+' . substr($msisdn, 0, 3) . ' ' . substr($msisdn, 3, 2) . ' •• •• ' . substr($msisdn, -2);
    }
}
