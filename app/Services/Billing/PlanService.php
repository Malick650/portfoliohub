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
        // D-075 : une formule payante écrite directement dans la base ne donne aucun droit.
        if ($plan && (float) $plan->prix > 0 && ! \App\Services\Payment\IntegritePaiements::formuleValide((int) $user->id)) {
            $plan = $plans->first(fn ($p) => (float) $p->prix === 0.0);
        }

        $daysLeft = null;
        if ($user->plan_end_date && $plan && (int) $plan->duree_jours > 0) {
            $daysLeft = (int) ceil(($user->plan_end_date->getTimestamp() - time()) / 86400);
        }

        // Formule échue : l'écran garde son nom et sa date, mais TOUS les droits (prix, nombres, publication) redeviennent ceux de la formule gratuite.
        $expired = $daysLeft !== null && $daysLeft <= 0;
        $droits = $expired ? $plans->first(fn ($p) => (float) $p->prix === 0.0) : $plan;

        $creationPrice = (float) ($droits->prix_creation_portfolio ?? 0);
        $currency = $droits->devise ?? $plan->devise ?? 'XOF';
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
            'name' => $plan->nom ?? self::nomDefaut(),
            'price' => (float) ($droits->prix ?? 0),
            'currency' => $currency,
            'durationDays' => (int) ($plan->duree_jours ?? 0),
            'portfolioMax' => (int) ($droits->nombre_portfolios_max ?? 0),
            'cvMax' => (int) ($droits->nombre_cv_max ?? 0),
            'portfoliosInclus' => $droits !== null && (bool) ($droits->portfolios_inclus ?? true),
            'cvInclus' => $droits !== null && (bool) ($droits->cv_inclus ?? true),
            'modificationLimit' => (int) ($droits->nb_tentatives_modification ?? 0),
            // Sans abonnement payant, un document se paie à l'unité : ses modifications viennent du tarif (D-144).
            'cvModificationLimit' => (float) ($droits->prix ?? 0) > 0 ? (int) $droits->nb_tentatives_modification : Tarifs::modifications('cv', (int) ($droits->nb_tentatives_modification ?? 0)),
            'portfolioModificationLimit' => (float) ($droits->prix ?? 0) > 0 ? (int) $droits->nb_tentatives_modification : Tarifs::modifications('portfolio', (int) ($droits->nb_tentatives_modification ?? 0)),
            'portfolioCreationPrice' => $creationPrice,
            'cvCreationPrice' => (float) ($droits->prix_creation_cv ?? 0),
            'daysLeft' => $daysLeft,
            'expired' => $expired,
            'isPremium' => ! $expired && $premium && $plan && (int) $premium->id === (int) $plan->id,
            'premiumName' => $premium->nom ?? 'Premium',
        ];
    }

    /** Formule d'un nouveau compte (D-143) : celle à 0, sinon aucune. Jamais la moins chère des formules payantes. */
    public static function depart(): int
    {
        return (int) (Abonnement::where('prix', 0)->orderBy('id')->value('id') ?? 0);
    }

    /** Page qui suit la création du compte : paiement de la formule choisie, choix d'une formule s'il n'en existe aucune à 0, sinon null (suite normale). */
    public static function suiteInscription(int $planId): ?string
    {
        if ($planId > 0 && (float) Abonnement::whereKey($planId)->value('prix') > 0) {
            return '/utilisateur/paiement/' . $planId;
        }

        return self::depart() === 0 && Abonnement::exists() ? '/utilisateur/abonnement' : null;
    }

    /** Ce que donne une formule, en phrases courtes (e-mails, choix de la formule à l'inscription). @return list<string> */
    public static function avantages(object $p): array
    {
        $n = static fn (int $v, string $un, string $des): string => $v === 0 ? ucfirst($des) . ' sans limite' : $v . ' ' . ($v > 1 ? $des : $un);
        $l = [];
        if ((int) ($p->cv_inclus ?? 1)) {
            $l[] = $n((int) ($p->nombre_cv_max ?? 0), 'CV', 'CV');
        }
        if ((int) ($p->portfolios_inclus ?? 1)) {
            $l[] = $n((int) ($p->nombre_portfolios_max ?? 0), 'portfolio', 'portfolios');
        }
        $l[] = ($p->lettres_max ?? null) === null ? 'Lettres sans limite' : (int) $p->lettres_max . ' lettre' . ((int) $p->lettres_max > 1 ? 's' : '');
        $r = $p->recherches_jour ?? null;
        $l[] = $r === null ? 'Recherches d’offres sans limite' : (int) $r . ' recherche' . ((int) $r > 1 ? 's' : '') . ' d’offres par jour';
        if ((int) ($p->ia_active ?? 0)) {
            $l[] = 'Aide de l’intelligence artificielle';
        }
        if ((int) ($p->offres_alertes ?? 0)) {
            $l[] = 'Alertes de nouvelles offres';
        }

        return $l;
    }

    /** Nom de la formule à prix 0, tel que l'administration l'a écrit (« Basique »…) ; jamais « Gratuit » inventé (D-131). */
    public static function nomDefaut(): string
    {
        static $nom = null;

        return $nom ??= (string) (rescue(fn () => \Illuminate\Support\Facades\DB::table('abonnements')->where('prix', 0)->orderBy('id')->value('nom'), null, false) ?: 'Sans formule');
    }
}
