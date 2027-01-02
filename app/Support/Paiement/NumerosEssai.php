<?php

declare(strict_types=1);

namespace App\Support\Paiement;

/**
 * D-155 — Numéros et cartes d'essai des PAIEMENTS, recopiés de la documentation des passerelles, jamais inventés.
 * Moneroo : docs.moneroo.io/payments/testing. KKiaPay : docs.kkiapay.me, guide du bac à sable. PawaPay : docs.pawapay.io/v2/docs/test_numbers, tableaux « Deposit ».
 * FedaPay : opérateur d'essai « momo_test » (D-146). PayDunya : documentation fermée à la lecture automatique, rien n'est affiché.
 * Les numéros des retraits sont différents : ReseauxRetrait::ESSAIS.
 */
final class NumerosEssai
{
    /** Passerelle => [logo, réseau => [[numéro, résultat : ok|ko|attente, précision]]] */
    private const LISTE = [
        'Moneroo' => ['moneroo', ['Test Moneroo (dollars)' => [['4149518161', 'ok'], ['4149518163', 'ko'], ['4149518162', 'attente']]]],
        'FedaPay' => ['fedapay', ['Mobile Money, Bénin' => [['64000001', 'ok'], ['66000001', 'ok']]]],
        'KKiaPay' => ['kkiapay', [
            'MTN, Bénin' => [['61000000', 'ok'], ['97000000', 'ok'], ['61000002', 'ko', 'Solde insuffisant'], ['61000003', 'ko', 'Paiement refusé'], ['61000001', 'ko', 'Erreur de traitement'], ['61100000', 'ok', 'Après une minute']],
            'Moov, Bénin' => [['68000000', 'ok'], ['95000000', 'ok'], ['68000002', 'ko', 'Solde insuffisant'], ['68000003', 'ko', 'Paiement refusé'], ['68000001', 'ko', 'Erreur de traitement'], ['68100000', 'ok', 'Après une minute']],
            'MTN, Côte d\'Ivoire' => [['2250577100000', 'ok'], ['2250577100002', 'ko', 'Solde insuffisant'], ['2250577100001', 'ko', 'Erreur de traitement']],
            'Carte bancaire' => [
                ['4242 4242 4242 4242', 'ok', 'Expire 01/31, CVV 812, PIN 3310, code 12345'], ['5531 8866 5214 2950', 'ok', 'Expire 09/32, CVV 564, PIN 3310, code 12345'],
                ['5258 5859 2266 6506', 'ko', 'Solde insuffisant. Expire 09/31, CVV 883, PIN 3310, code 12345'], ['5590 1317 4329 4314', 'ko', 'Carte frauduleuse. Expire 11/32, CVV 887, PIN 3310, code 12345'],
            ],
        ]],
        'PawaPay' => ['pawapay', [
            'MTN, Bénin' => [['22951345789', 'ok'], ['22951345039', 'ko', 'Non validé par le client'], ['22951345029', 'ko', 'Client introuvable'], ['22951345129', 'attente']],
            'Moov, Bénin' => [['22995345789', 'ok'], ['22995345679', 'ko', 'Non validé par le client'], ['22995345639', 'attente']],
            'MTN, Côte d\'Ivoire' => [['2250503456789', 'ok'], ['2250503456039', 'ko', 'Non validé par le client'], ['2250503456129', 'attente']],
            'Orange, Côte d\'Ivoire' => [['2250734567890', 'ok'], ['2250734567030', 'ko', 'Non validé par le client'], ['2250734567130', 'attente']],
            'Moov, Côte d\'Ivoire' => [['2250103456789', 'ok'], ['2250103456049', 'ko', 'Solde insuffisant']],
            'Orange, Sénégal' => [['221773456789', 'ok'], ['221773456049', 'ko', 'Solde insuffisant'], ['221773456129', 'attente']],
            'Free, Sénégal' => [['221763456789', 'ok'], ['221763456049', 'ko', 'Solde insuffisant'], ['221763456129', 'attente']],
            'MTN, Cameroun' => [['237653456789', 'ok'], ['237653456039', 'ko', 'Non validé par le client'], ['237653456129', 'attente']],
            'Orange, Cameroun' => [['237693456789', 'ok'], ['237693456049', 'ko', 'Solde insuffisant'], ['237693456129', 'attente']],
        ]],
    ];

    public const RESULTATS = ['ok' => 'Réussi', 'ko' => 'Échoué', 'attente' => 'En attente'];

    /** @return array<string, string> passerelle => logo */
    public static function passerelles(): array
    {
        return array_map(static fn (array $p): string => $p[0], self::LISTE);
    }

    /** @return list<array{passerelle:string,logo:string,reseau:string,numero:string,lisible:string,resultat:string,precision:string}> */
    public static function tous(): array
    {
        $out = [];
        foreach (self::LISTE as $nom => [$logo, $reseaux]) {
            foreach ($reseaux as $reseau => $numeros) {
                foreach ($numeros as $n) {
                    $out[] = ['passerelle' => $nom, 'logo' => $logo, 'reseau' => $reseau, 'numero' => str_replace(' ', '', $n[0]),
                        'lisible' => strlen($n[0]) === 8 ? implode(' ', str_split($n[0], 2)) : ReseauxRetrait::lisible($n[0]), 'resultat' => $n[1], 'precision' => $n[2] ?? ''];
                }
            }
        }

        return $out;
    }
}
