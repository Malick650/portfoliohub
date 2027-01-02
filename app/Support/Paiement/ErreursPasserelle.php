<?php

declare(strict_types=1);

namespace App\Support\Paiement;

/**
 * D-103 — Une erreur de passerelle, dite simplement : la cause, puis quoi faire. Le message d'origine reste visible dans « Erreur technique ».
 * Codes : PawaPay (docs.pawapay.io, « Failure codes »), Moneroo (docs.moneroo.io, « Errors »). KKiaPay, FedaPay et PayDunya n'en publient pas la liste :
 * leurs messages sont reconnus par leurs mots. Un message inconnu n'est jamais deviné.
 */
final class ErreursPasserelle
{
    /** @var list<array{0:string,1:string,2:string}> motif, cause, quoi faire. Du plus précis au plus général. */
    private const RETRAIT = [
        ['failed test payout|valid test phone', 'Essai refusé : la passerelle d’essai ne reconnaît pas ce numéro comme un numéro qui réussit.', 'Aucun argent réel n’est concerné. Reprenez un numéro d’essai proposé dans la fenêtre.'],
        ['PAWAPAY_WALLET_OUT_OF_FUNDS|WALLET_OUT_OF_FUNDS|INSUFFICIENT|not enough (funds|balance)|solde (est )?insuffisant|fonds insuffisants', 'La passerelle n’a pas assez d’argent sur le compte de ce pays.', 'Regardez le solde du pays qui reçoit : l’argent encaissé dans un autre pays n’y est pas disponible.'],
        ['RECIPIENT_NOT_FOUND|PAYER_NOT_FOUND|recipient.*(not found|introuvable)', 'Ce numéro n’a pas de compte Mobile Money chez cet opérateur.', 'Vérifiez le numéro et le réseau choisi (MTN, Moov, Orange…).'],
        // Messages réellement reçus par le site (août à décembre 2026).
        ['No active payout flow', 'PawaPay n’a pas activé les retraits pour cet opérateur dans ce pays.', 'Écrivez à PawaPay pour faire activer les « payouts » de ce pays et de cet opérateur. Recevoir des paiements ne suffit pas.'],
        ['do not have permission|permission to perform', 'La passerelle n’autorise pas les retraits avec ce compte ou cette clé.', 'Demandez à la passerelle (KKiaPay le plus souvent) d’ouvrir les retraits par API, puis reconnectez-la dans Moneroo.'],
        ['code 401|master ?key', 'La clé d’une passerelle reliée à Moneroo n’est plus valable.', 'Dans Moneroo, ouvrez les passerelles et reconnectez celle qui est en erreur avec sa nouvelle clé.'],
        ['initiated successfully', 'Moneroo avait accepté la demande, puis la passerelle l’a refusée.', 'La raison exacte est dans Moneroo, Transferts puis Transactions.'],
        ['inacti(ve|f)|not active|suspend', 'Le compte Mobile Money qui reçoit n’est pas actif.', 'Le titulaire doit l’activer chez son opérateur. Utilisez un autre numéro en attendant.'],
        ['WALLET_LIMIT_REACHED|limit (reached|exceeded)|plafond', 'Le compte qui reçoit a atteint son plafond chez l’opérateur.', 'Retirez moins, attendez, ou utilisez un autre numéro.'],
        ['CUSTOMER_NOT_ELIGIBLE|not eligible|KYC', 'Le compte qui reçoit est bloqué ou son identité n’est pas vérifiée.', 'Le titulaire doit régler cela avec son opérateur. Utilisez un autre numéro en attendant.'],
        ['AMOUNT_OUT_OF_BOUNDS|acceptable range|must be (at least|greater)|may not be greater|minimum|maximum', 'Ce montant est trop petit ou trop grand pour cet opérateur.', 'Essayez un autre montant.'],
        ['INVALID_AMOUNT|amount (field|must)', 'L’opérateur refuse ce montant.', 'Entrez un montant rond, sans centimes.'],
        ['INVALID_PHONE_NUMBER|msisdn|phone|num[ée]ro (invalide|refus)', 'Ce numéro est refusé.', 'Vérifiez qu’il est complet et qu’il correspond au réseau choisi.'],
        ['INVALID_CURRENCY|currency', 'Cet opérateur ne travaille pas dans cette monnaie.', 'Choisissez un réseau du bon pays.'],
        ['PAYOUTS_NOT_ALLOWED|payouts? (is|are)? ?not (allowed|enabled|activated)|HTTP 403', 'Les retraits ne sont pas ouverts sur ce compte.', 'Demandez à la passerelle d’activer les retraits (payouts) pour ce pays et cet opérateur.'],
        ['HTTP_SIGNATURE_ERROR|allowlist|whitelist|AUTHORI[SZ]ATION_ERROR', 'La passerelle refuse l’accès depuis ce serveur.', 'Vérifiez chez elle la liste des adresses autorisées et la signature des demandes.'],
        ['gateway.*(credential|key|invalid|not configured)|invalid (api )?key|cl[ée].*invalide', 'La clé d’une passerelle reliée à Moneroo n’est plus valable.', 'Dans Moneroo, ouvrez Passerelles puis Transferts, et reconnectez celle qui est en erreur.'],
        ['HTTP 401|NO_AUTHENTICATION|AUTHENTICATION_ERROR|unauthenticated|unauthorized', 'La clé API est refusée.', 'Vérifiez dans « Moyens de paiement » la clé du mode choisi (réel ou essai).'],
        ['INVALID_PROVIDER|method.*(invalid|not (available|supported|found))|no (available )?gateway|not supported', 'Aucune passerelle reliée ne sait payer ce réseau.', 'Dans Moneroo, activez ce réseau dans les transferts, ou choisissez un autre réseau.'],
        ['MANUALLY_CANCELLED|cancell?ed|annul', 'Le retrait a été annulé chez la passerelle.', 'Rien n’est parti. Vous pouvez le refaire.'],
        ['rejected|rejet', 'La passerelle a rejeté le retrait.', 'Rien n’est parti. Regardez la raison sur son site.'],
        ['expired|expir', 'Le retrait a expiré avant d’être traité.', 'Rien n’est parti. Vous pouvez le refaire.'],
        ['PROVIDER_TEMPORARILY_UNAVAILABLE|HTTP 5\d\d|temporarily|maintenance|unavailable|indisponible', 'L’opérateur ou la passerelle est en panne.', 'Attendez un peu avant de recommencer.'],
        ['HTTP 429|too many', 'Trop de demandes en peu de temps.', 'Attendez une minute, puis réessayez.'],
        ['injoignable|cURL error|timed? ?out', 'Le site n’a pas pu joindre la passerelle.', 'Vérifiez la liste des retraits avant de recommencer.'],
    ];

    private const PAIEMENT = [
        ['INSUFFICIENT|not enough|insuffisant', 'Le client n’avait pas assez d’argent sur son compte.', 'Il peut réessayer après avoir rechargé, ou avec un autre moyen.'],
        ['PAYMENT_NOT_APPROVED|not approved|declined|refus', 'Le client n’a pas validé, ou sa banque a refusé.', 'Il doit confirmer avec son code secret, ou contacter sa banque pour une carte.'],
        ['PAYMENT_IN_PROGRESS', 'Un autre paiement de ce client attendait encore.', 'Il doit terminer ou laisser expirer le premier.'],
        ['PAYER_NOT_FOUND|RECIPIENT_NOT_FOUND', 'Ce numéro n’a pas de compte chez cet opérateur.', 'Le client doit vérifier son numéro et son réseau.'],
        ['DEPOSITS_NOT_ALLOWED', 'Les paiements ne sont pas ouverts pour cet opérateur.', 'Demandez à la passerelle de les activer.'],
        ['timed? ?out|expired|expir', 'Le client n’a pas répondu à temps.', 'Il peut recommencer.'],
        ['cancell?ed|annul|abandon', 'Le client a quitté avant de payer.', ''],
    ];

    /** @return array{cause:string, faire:string}|null null : message inconnu, à montrer tel quel. */
    public static function expliquer(string $technique, string $genre = 'retrait'): ?array
    {
        $liste = $genre === 'paiement' ? [...self::PAIEMENT, ...array_slice(self::RETRAIT, 3)] : self::RETRAIT;
        foreach ($liste as [$motif, $cause, $faire]) {
            if ($technique !== '' && preg_match('~' . $motif . '~iu', $technique)) {
                return ['cause' => $cause, 'faire' => $faire];
            }
        }

        return null;
    }

    public static function phrase(string $technique, string $genre = 'retrait'): string
    {
        $e = self::expliquer($technique, $genre);

        return $e ? trim($e['cause'] . ' ' . $e['faire']) : ($genre === 'retrait' ? 'La passerelle a refusé le retrait sans donner de raison connue. Regardez l’erreur technique dans le détail.' : ($technique !== '' ? 'L’opérateur a refusé le paiement sans donner de raison. Le client peut réessayer ou changer de moyen de paiement.' : ''));
    }
}
