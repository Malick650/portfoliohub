<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Support\Paiement\PaiementAffichage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pages « Abonnement » et « Transactions » de l'espace utilisateur. */
class BillingPagesController extends Controller
{
    use BuildsShell;

    public function subscription(Request $request)
    {
        $user = $request->user();
        $shell = $this->shell($user);
        $plan = $shell['planInfo'];

        $allPlans = DB::table('abonnements')->orderBy('prix')
            ->get()
            ->map(fn ($r) => (array) $r)->all();

        $currentSub = null;
        $daysLeft = null;
        if ($plan->plan) {
            $currentSub = [
                'subscription_id' => $plan->planId, 'plan_end_date' => $user->plan_end_date?->toDateTimeString(),
                'id' => $plan->planId, 'name' => $plan->name, 'price' => (float) $plan->plan->prix, 'currency' => $plan->currency,
                'duration_days' => $plan->durationDays, 'max_portfolios' => $plan->portfolioMax,
                'description' => $plan->plan->description, 'portfolio_creation_price' => $plan->portfolioCreationPrice,
                // État affiché par la carte « Mon abonnement » : actif ou expiré, date d'échéance, part de la période déjà écoulée.
                'is_active' => ! $plan->expired,
                'expires_at' => ($user->plan_end_date && $plan->durationDays > 0) ? $user->plan_end_date->format('d/m/Y') : null,
                'pct_used' => ($plan->durationDays > 0 && $plan->daysLeft !== null)
                    ? (int) round(min(100, max(0, ($plan->durationDays - min(max(0, $plan->daysLeft), $plan->durationDays)) / $plan->durationDays * 100)))
                    : 0,
            ];
            $daysLeft = $plan->daysLeft !== null ? max(0, $plan->daysLeft) : null;
        }

        return response()->view('user.abonnement', $shell + [
            'user_initials' => $shell['initials'],
            'plan_end_date' => $user->plan_end_date?->toDateTimeString(),
            'nb_portfolios' => $user->portfolios()->count(),
            'can_create_cv' => $plan->isPremium,
            'allPlans' => $allPlans, 'currentSub' => $currentSub, 'daysLeft' => $daysLeft,
            'defColors' => ['linear-gradient(135deg,#667eea,#764ba2)', 'linear-gradient(135deg,#11998e,#38ef7d)', 'linear-gradient(135deg,#f093fb,#f5576c)', 'linear-gradient(135deg,#4facfe,#00f2fe)'],
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
        ]);
    }

    public function transactions(Request $request)
    {
        $user = $request->user();
        $shell = $this->shell($user);
        $uid = $user->id;

        $pf = DB::table('paiement as p')->leftJoin('portfolios as po', 'po.id', '=', 'p.portfolio_id')->where('p.user_id', $uid)
            ->orderByDesc('p.created_at')->limit(200)
            ->get(['p.id', 'p.reference', 'p.montant', DB::raw("COALESCE(p.devise,'XOF') AS devise"), 'p.statut', 'p.created_at',
                DB::raw("'Portfolio' AS type_label"), DB::raw("COALESCE(po.slug, p.portfolio_slug) AS item_nom"),
                'p.moneroo_payment_id as payment_gateway_id', 'p.ip_payeur', DB::raw("'paiement' AS _table"), DB::raw(PaiementAffichage::select('paiement'))]);
        $cv = DB::table('paiement_cv as p')->where('p.user_id', $uid)->orderByDesc('p.created_at')->limit(200)
            ->get(['p.id', 'p.reference', 'p.montant', DB::raw("COALESCE(p.devise,'XOF') AS devise"), 'p.statut', 'p.created_at',
                DB::raw("'CV' AS type_label"), DB::raw("COALESCE(p.cv_slug,'') AS item_nom"),
                'p.moneroo_payment_id as payment_gateway_id', DB::raw('NULL AS ip_payeur'), DB::raw("'paiement_cv' AS _table"), DB::raw(PaiementAffichage::select('paiement_cv'))]);
        $ab = DB::table('paiements as p')->leftJoin('abonnements as a', 'a.id', '=', 'p.abonnement_id')->where('p.user_id', $uid)
            ->orderByDesc('p.created_at')->limit(200)
            ->get(['p.id', 'p.reference', 'p.montant', DB::raw("COALESCE(p.devise,'XOF') AS devise"), 'p.statut',
                DB::raw('COALESCE(p.date_paiement, p.created_at) AS created_at'), DB::raw("'Abonnement' AS type_label"),
                DB::raw("COALESCE(a.nom,'') AS item_nom"), 'p.reference as payment_gateway_id', DB::raw('NULL AS ip_payeur'), DB::raw("'paiements' AS _table"),
                DB::raw(PaiementAffichage::select('paiements'))]);

        // D-059 : montant réellement payé (frais compris), moyen réel et numéro masqué quand Moneroo a été interrogé.
        $all = collect([$pf, $cv, $ab])->flatten(1)->map(fn ($r) => PaiementAffichage::completer((array) $r))
            ->sortByDesc(fn ($t) => strtotime((string) $t['created_at']))->take(300)->values()->all();

        $nbSucces = $nbAttente = $nbEchec = 0;
        $totalEncaisse = 0.0;
        foreach ($all as $i => &$tx) {
            $s = strtolower(trim((string) ($tx['statut'] ?? '')));
            $tx['statut'] = match (true) {
                in_array($s, ['succes', 'success'], true) => 'success',
                in_array($s, ['echec', 'failed', 'cancelled', 'invalidated', 'expire'], true) => 'failed',
                default => 'pending',
            };
            if ($tx['statut'] === 'success') {
                $nbSucces++;
                $totalEncaisse += (float) $tx['montant_affiche'];
            } elseif ($tx['statut'] === 'pending') {
                $nbAttente++;
            } else {
                $nbEchec++;
            }
            $tx['date_fmt'] = date('d/m/Y H:i', strtotime((string) ($tx['created_at'] ?? 'now')));
            $tx['_idx'] = $i;
            foreach (['item_nom', 'reference', 'payment_gateway_id', 'ip_payeur'] as $k) {
                $tx[$k] = $tx[$k] ?? '';
            }
        }
        unset($tx);

        $txJson = json_encode(array_map(fn ($t) => [
            'idx' => $t['_idx'], 'id' => $t['id'], 'reference' => $t['reference'], 'montant' => $t['montant'] ?? 0,
            'devise' => $t['devise'] ?? 'XOF', 'statut' => $t['statut'], 'type_label' => $t['type_label'], 'item_nom' => $t['item_nom'],
            'date_fmt' => $t['date_fmt'], '_table' => $t['_table'] ?? '',
        ] + ['volet' => PaiementAffichage::volet($t, false) + ($t['statut'] !== 'success' ? [] : ['facture' => [
                'base' => rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/'),
                'plateforme' => (string) APP_NAME, 'site' => (string) request()->getHost(),
                'client' => (string) (auth()->user()->fullname ?? ''), 'email' => (string) (auth()->user()->email ?? ''),
                'pays' => (string) (auth()->user()->country ?? ''),
                'objet' => trim($t['type_label'] . ($t['item_nom'] !== '' ? ' - ' . $t['item_nom'] : '')),
            ]])], $all), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]';

        return response()->view('user.transactions', $shell + [
            'user_initials' => $shell['initials'],
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
            'transactions' => $all, 'totalTx' => count($all), 'nbSucces' => $nbSucces, 'nbAttente' => $nbAttente, 'nbEchec' => $nbEchec,
            'totalEncaisse' => $totalEncaisse, 'total_notif_badge' => $shell['nb_notifs_unread'] + $shell['nb_support_unread'], 'txJson' => $txJson,
        ]);
    }
}
