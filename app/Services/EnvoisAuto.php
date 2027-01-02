<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

/** E-mails que le site envoie tout seul (D-145) : une case par sorte dans /admin/subscriptions. Décochée, aucun e-mail de cette sorte ne part. */
final class EnvoisAuto
{
    /** code => [titre, à qui et quand] */
    public const LISTE = [
        'fin' => ['Fin d’un abonnement', 'Trois jours avant la fin, puis le jour où l’abonnement se termine.'],
        'depart' => ['Accès offert qui prend une date de fin', 'Aux comptes qui utilisaient un plan sans l’avoir payé, quand vous fixez une date de fin.'],
        'abandon' => ['Paiement commencé mais pas terminé', 'Une fois, trois heures après.'],
        'offre' => ['Présentation d’un plan payant', 'Aux clients sans abonnement payé, 5 jours puis 21 jours après leur inscription.'],
        'cv' => ['CV pas encore en ligne', 'Trois rappels au plus pour un CV, espacés de plusieurs jours.'],
        'jaime' => ['Un portfolio reçoit un « j’aime »', 'Au propriétaire du portfolio, un par jour au plus, même si plusieurs personnes l’aiment.'],
        'portfolio' => ['Portfolio pas encore en ligne', 'Trois rappels au plus pour un portfolio, espacés de plusieurs jours.'],
    ];

    public static function actif(string $code): bool
    {
        return isset(self::LISTE[$code]) && Setting::value('envoi_' . $code, '1') !== '0';
    }

    public static function regler(string $code, bool $actif): bool
    {
        if (! isset(self::LISTE[$code])) {
            return false;
        }
        Setting::put('envoi_' . $code, $actif ? '1' : '0');

        return true;
    }
}
