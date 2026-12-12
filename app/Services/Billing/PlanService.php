<?php

namespace App\Services\Billing;

use App\Models\Abonnement;
use App\Models\User;

/**
 * Photographie de l'abonnement effectif d'un utilisateur (même règles que l'ancien site) :
 * plan inconnu => plan gratuit ; abonnement échu => expiré ; « premium » = plan le plus cher.
 */
class PlanService
{
    public function forUser(User $user): object
    {
        $plans = Abonnement::orderBy('prix')->get();
        $plan = $plans->firstWhere('id', $user->plan) ?? $plans->first(fn ($p) => (float) $p->prix === 0.0);
        $premium = $plans->sortByDesc('prix')->first();

        $daysLeft = null;
        if ($user->plan_end_date && $plan && (int) $plan->duree_jours > 0) {
            $daysLeft = (int) ceil(($user->plan_end_date->getTimestamp() - time()) / 86400);
        }

        $creationPrice = (float) ($plan->prix_creation_portfolio ?? 0);
        $currency = $plan->devise ?? 'XOF';
        if ($creationPrice <= 0) {
            $fallback = $plans->where('prix_creation_portfolio', '>', 0)->sortBy('prix_creation_portfolio')->first();
            if ($fallback) {
                $creationPrice = (float) $fallback->prix_creation_portfolio;
                $currency = $fallback->devise ?? 'XOF';
            }
        }

        return (object) [
            'plan' => $plan,
            'planId' => $plan?->id,
            'name' => $plan->nom ?? 'Gratuit',
            'price' => (float) ($plan->prix ?? 0),
            'currency' => $currency,
            'durationDays' => (int) ($plan->duree_jours ?? 0),
            'portfolioMax' => (int) ($plan->nombre_portfolios_max ?? 0),
            'cvMax' => (int) ($plan->nombre_cv_max ?? 0),
            'modificationLimit' => (int) ($plan->nb_tentatives_modification ?? 0),
            'portfolioCreationPrice' => $creationPrice,
            'cvCreationPrice' => (float) ($plan->prix_creation_cv ?? 0),
            'daysLeft' => $daysLeft,
            'expired' => $daysLeft !== null && $daysLeft <= 0,
            'isPremium' => $premium && $plan && (int) $premium->id === (int) $plan->id,
            'premiumName' => $premium->nom ?? 'Premium',
        ];
    }
}
