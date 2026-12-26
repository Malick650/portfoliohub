<?php

namespace App\Services\Billing;

use App\Models\Cv;
use App\Models\Lettre;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\Payment\IntegritePaiements;

/**
 * Brouillons privés (D-074) : le formulaire est ouvert à tout le monde, même quand la formule n'inclut pas ce type de document
 * ou que son nombre est atteint. Ce qui dépasse la formule reste un brouillon que seul son auteur voit : ni page publique, ni téléchargement.
 * Règle UNIQUE, appliquée par le serveur à l'enregistrement, à la publication, au paiement et au téléchargement.
 */
final class Brouillons
{
    /** Nombre de brouillons permis au-delà de la formule (évite qu'un robot remplisse la base). */
    public const MAX_EN_PLUS = 5;

    /** Nombre de documents compris dans la formule : null = illimité, 0 = type non compris. */
    public static function compris(User $proprietaire, string $type): ?int
    {
        if ($type === 'lettre') {
            return PlanDroits::pour($proprietaire)['lettres_max'];
        }
        $plan = app(PlanService::class)->forUser($proprietaire);
        if (! ($type === 'cv' ? $plan->cvInclus : $plan->portfoliosInclus)) {
            return 0;
        }
        $max = $type === 'cv' ? $plan->cvMax : $plan->portfolioMax;

        return $max > 0 ? $max : null;   // 0 dans la formule = illimité
    }

    /** Ce document (0 = nouveau) dépasse-t-il la formule ? Les premiers créés sont compris, les suivants non. */
    public static function horsFormule(User $proprietaire, string $type, int $id = 0): bool
    {
        $max = self::compris($proprietaire, $type);
        if ($max === null) {
            return false;
        }
        $q = self::requete($type)->where('user_id', $proprietaire->id);
        if ($id <= 0) {
            return $q->count() >= $max;
        }

        return $q->clone()->where('id', $id)->exists() && $q->where('id', '<=', $id)->count() > $max && ! self::paye($type, $id);
    }

    /** Trop de brouillons au-delà de la formule : la création est alors refusée. */
    public static function plein(User $proprietaire, string $type): bool
    {
        $max = self::compris($proprietaire, $type);

        return $max !== null && self::requete($type)->where('user_id', $proprietaire->id)->count() >= $max + self::MAX_EN_PLUS;
    }

    /** Document débloqué par un paiement à l'unité réussi. */
    public static function paye(string $type, int $id): bool
    {
        return $type !== 'lettre' && IntegritePaiements::documentPaye($type, $id);   // paiement authentique seulement (D-075)
    }

    private static function requete(string $type)
    {
        return match ($type) {
            'cv' => Cv::query(),
            'lettre' => Lettre::query(),
            default => Portfolio::query(),
        };
    }
}
