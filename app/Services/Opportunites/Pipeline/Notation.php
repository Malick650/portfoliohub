<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Note de l'offre elle-même, 0-100, sans profil (§ 10 étape 6). La note qui dépend du profil est recalculée à l'affichage.
 *  pertinence 0-35, fraîcheur 0-20, fiabilité de la source 0-15, complétude 0-15, proximité 0-15, pénalités.
 */
final class Notation
{
    /** @return array{note:int, details:array<string,int|float>} */
    public static function noter(Contexte $c, string $titre, string $texte, array $champs, int $arnaque, string $chercheur, ?int $fiabiliteSource = null, ?string $passage = null): array
    {
        $t = ' ' . Texte::normaliser($titre) . ' ';
        $x = ' ' . Texte::normaliser($texte) . ' ';
        $pert = 0;
        $metier = Texte::normaliser($c->metier);
        $cherche = function (string $mot, int $pts) use ($t, $x, &$pert) {
            if ($mot === '') {
                return;
            }
            if (str_contains($t, ' ' . $mot . ' ') || str_contains($t, ' ' . $mot)) {
                $pert = max($pert, $pts);
            } elseif (str_contains($x, ' ' . $mot)) {
                $pert = max($pert, intdiv($pts, 2));
            }
        };
        if ($metier === '') {
            $pert = 20;   // aucune phrase : offres du pays, pertinence neutre
        } else {
            $cherche($metier, 35);
            $cherche(Texte::normaliser($c->metierLocal), 35);
            foreach ($c->synonymes as $s) {
                $cherche(Texte::normaliser($s), 28);
            }
            foreach ($c->motsIsoles as $m) {
                $cherche($m, 15);
            }
        }
        if ($c->service === 'bourse') {
            $pert = max($pert, 22);   // beaucoup de bourses couvrent toutes les filières sans les citer (D-086)
        }
        $pub = $champs['date_publication'] ?? null;
        $age = $pub ? max(0, (int) floor((time() - strtotime((string) $pub)) / 86400)) : null;
        $fraicheur = $age === null ? 8 : (int) round(20 * max(0, 1 - $age / 30));
        $fiab = $fiabiliteSource === null ? 7 : (int) round(15 * $fiabiliteSource / 100);
        $compl = (($champs['email'] ?? null) || ($champs['tel'] ?? null) || ($champs['whatsapp'] ?? null) ? 6 : 0)
            + (($champs['employeur'] ?? null) ? 4 : 0) + (($champs['date_limite'] ?? null) ? 3 : 0) + (($champs['lieu'] ?? null) ? 2 : 0);
        $prox = 10;
        $ou = Texte::normaliser(($champs['lieu'] ?? '') . ' ' . $titre . ' ' . mb_substr($passage ?? $texte, 0, 400));
        if ($c->ville !== '' && array_filter(\App\Services\Opportunites\Noyau\Villes::ecritures($c->ville), fn ($v) => str_contains($ou, Texte::normaliser($v)))) {
            $prox = 15;
        }
        $bonus = 0;
        if ($chercheur === 'facebook') {
            $bonus += ($compl >= 6 ? 10 : 0) + (($champs['date_limite'] ?? null) ? 5 : 0) + ($age !== null && $age > 30 ? -20 : 0);
        }
        $pen = (int) round($arnaque / 2);
        $limite = $champs['date_limite'] ?? null;
        if ($limite && strtotime((string) $limite) < strtotime(date('Y-m-d'))) {
            $pen += 30;
        }
        $note = max(0, min(100, $pert + $fraicheur + $fiab + $compl + $prox + $bonus - $pen));

        return ['note' => $note, 'details' => ['pertinence' => $pert, 'fraicheur' => $fraicheur, 'fiabilite' => $fiab, 'completude' => $compl,
            'proximite' => $prox, 'bonus' => $bonus, 'penalites' => $pen]];
    }
}
