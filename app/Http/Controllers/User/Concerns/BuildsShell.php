<?php

namespace App\Http\Controllers\User\Concerns;

use App\Models\PortfolioNotification;
use App\Models\Setting;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\Billing\PlanService;

/** Variables communes à toutes les pages de l'espace utilisateur (menu latéral, badges, abonnement). */
trait BuildsShell
{
    protected function shell(User $user): array
    {
        $plan = app(PlanService::class)->forUser($user);

        $initials = '';
        foreach (explode(' ', (string) $user->fullname) as $part) {
            if ($part !== '') {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return [
            'planInfo' => $plan,
            'user_name' => $user->fullname,
            'user_email' => $user->email,
            'user_prenom' => explode(' ', (string) $user->fullname)[0],
            'user_avatar_url' => $user->avatar_url,
            'initials' => mb_substr($initials, 0, 2) ?: 'U',
            'user_plan_id' => $plan->planId,
            'user_plan_name' => $plan->name,
            'user_plan_prix' => $plan->price,
            'user_plan_display' => mb_strtoupper($plan->name),
            'is_premium_user' => $plan->isPremium,
            'premium_plan_nom' => $plan->premiumName,
            'jours_restants' => $plan->daysLeft,
            'duree_jours' => $plan->durationDays,
            'nb_portfolios_max' => $plan->portfolioMax,
            'nb_tentatives_modification' => $plan->modificationLimit,
            'prix_creation_portfolio' => $plan->portfolioCreationPrice,
            'devise_pf' => $plan->currency,
            'dynamicAppName' => Setting::platformName(),
            'publicBaseUrl' => url('/'),
            'mediaBaseUrl' => '/',
            'nb_notifs_unread' => PortfolioNotification::where(['user_id' => $user->id, 'is_read' => 0])->count() + \App\Support\Paiement\PaiementNotifs::nonLues((int) $user->id),
            'nb_support_unread' => SupportMessage::where(['user_id' => $user->id, 'sender' => 'admin', 'is_read' => 0])->count(),
        ];
    }

    protected function jsonForScript(mixed $value, bool $object = false): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

        return json_encode($value ?: ($object ? (object) [] : []), $flags) ?: ($object ? '{}' : '[]');
    }
}
