<?php

declare(strict_types=1);

namespace App\Services;

/** Ce que Gmail regarde avant d'accepter un e-mail du site : expéditeur, SPF et DMARC du domaine (D-096). Lecture du DNS public seulement. */
final class ControleCourriel
{
    /** @param callable(string):list<string>|null $lire lecture d'un enregistrement TXT (remplacée dans les tests) @return list<array{nom:string,ok:bool,texte:string}> */
    public static function etat(string $expediteur, string $domaineSite, ?callable $lire = null): array
    {
        $lire ??= static fn (string $n): array => array_column(@dns_get_record($n, DNS_TXT) ?: [], 'txt');
        $dom = strtolower((string) substr((string) strrchr($expediteur, '@'), 1));
        if ($dom === '') {
            return [['nom' => 'Expéditeur', 'ok' => false, 'texte' => 'Aucune adresse d’envoi n’est réglée.']];
        }
        $memeDomaine = $domaineSite === '' || $dom === $domaineSite || str_ends_with($domaineSite, '.' . $dom) || str_ends_with($dom, '.' . preg_replace('/^www\./', '', $domaineSite))
            || $dom === preg_replace('/^www\./', '', $domaineSite);
        $spf = array_values(array_filter($lire($dom), static fn ($t) => stripos((string) $t, 'v=spf1') === 0));
        $dmarc = array_values(array_filter($lire('_dmarc.' . $dom), static fn ($t) => stripos((string) $t, 'v=DMARC1') === 0));

        return [
            ['nom' => 'Expéditeur', 'ok' => $memeDomaine, 'texte' => $memeDomaine ? $expediteur : $expediteur . ' n’est pas une adresse de ' . $domaineSite . '. Créez une adresse sur votre domaine et envoyez avec elle.'],
            ['nom' => 'SPF', 'ok' => count($spf) === 1, 'texte' => match (true) {
                $spf === [] => 'Absent pour ' . $dom . '. Activez-le chez l’hébergeur du domaine.',
                count($spf) > 1 => 'Il y en a ' . count($spf) . ' pour ' . $dom . ' : gardez-en un seul, sinon aucun ne compte.',
                default => 'En place',
            }],
            ['nom' => 'DMARC', 'ok' => $dmarc !== [], 'texte' => $dmarc !== [] ? 'En place' : 'Absent. Ajoutez un enregistrement TXT « _dmarc » contenant : v=DMARC1; p=none'],
        ];
    }
}
