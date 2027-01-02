<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Point d'entrée unique de la couche React « temps réel » (public/js/ph-react.js).
 * GET /api/utilisateur/live/summary?t=dashboard,notifications,transactions,portfolios,cv,plan
 * Renvoie toujours les pastilles (notifications, support) et, pour chaque thème demandé, une empreinte (v)
 * qui change dès que les données changent : la page se met alors à jour sans rechargement.
 */
class LiveController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();
        $uid = (int) $user->id;
        $topics = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('t', '')))));

        $notif = (int) DB::table('portfolio_notifications')->where(['user_id' => $uid, 'is_read' => 0])->count()
            + \App\Support\Paiement\PaiementNotifs::nonLues($uid);
        $support = (int) DB::table('support_messages')->where(['user_id' => $uid, 'sender' => 'admin', 'is_read' => 0])->count();

        $out = [
            'success' => true,
            'badges' => ['notif' => $notif, 'support' => min(1, $support), 'total' => $notif + $support],
            'v' => [],
        ];

        foreach ($topics as $t) {
            switch ($t) {
                case 'dashboard':
                    $out['dashboard'] = $this->dashboard($user);
                    $out['v']['dashboard'] = md5(json_encode($out['dashboard']));
                    break;
                case 'notifications':
                    $out['v']['notifications'] = md5(json_encode([
                        \App\Support\Paiement\PaiementNotifs::liste($uid)[0]['maj'] ?? 0,
                        DB::table('portfolio_notifications')->where('user_id', $uid)->selectRaw('COUNT(*) c, COALESCE(MAX(id),0) m')->first(),
                        DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $uid)->selectRaw('COUNT(*) c, COALESCE(MAX(v.id),0) m')->first(),
                        DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $uid)->selectRaw('COUNT(*) c, COALESCE(MAX(v.id),0) m')->first(),
                    ]));
                    break;
                case 'transactions':
                    \App\Services\Payment\PaymentService::programmerBalayage();
                    // D-059 : updated_at inclus → chaque étape enregistrée (initié, en cours, moyen réel connu, réussi) rafraîchit l'historique.
                    $out['v']['transactions'] = md5(json_encode([
                        DB::table('paiement')->where('user_id', $uid)->orderBy('id')->get(['id', 'statut', 'updated_at'])->all(),
                        DB::table('paiement_cv')->where('user_id', $uid)->orderBy('id')->get(['id', 'statut', 'updated_at'])->all(),
                        DB::table('paiements')->where('user_id', $uid)->orderBy('id')->get(['id', 'statut', 'updated_at'])->all(),
                    ]));
                    break;
                case 'portfolios':
                    $out['v']['portfolios'] = md5(json_encode(
                        // Lot C : nb_modifications inclus (un paiement fait ailleurs remet le compteur à zéro → bandeaux à jour).
                        DB::table('portfolios')->where('user_id', $uid)->orderBy('id')->get(['id', 'slug', 'est_publie', 'template_id', 'nb_modifications', 'updated_at'])->all()
                    ));
                    break;
                case 'cv':
                    $out['v']['cv'] = md5(json_encode(
                        // Lot C : compteur et modèle payé inclus (paiement ou téléchargement faits ailleurs → bandeaux à jour).
                        DB::table('cv')->where('user_id', $uid)->orderBy('id')->get(['id', 'slug', 'est_publie', 'template_id', 'nb_modifications', 'modele_paye_id', 'updated_at'])->all()
                    ));
                    break;
                case 'lettres':
                    $out['v']['lettres'] = md5(json_encode(
                        DB::table('lettres')->where('user_id', $uid)->orderBy('id')->get(['id', 'doc_name', 'template', 'updated_at'])->all()
                    ));
                    break;
                case 'social':   // portfolios publiés, retirés, modifiés ou aimés : la page « Explorer » suit
                    $out['v']['social'] = \Illuminate\Support\Facades\Cache::remember('direct:social', 5, fn () => md5(json_encode([
                        DB::table('portfolios')->selectRaw('COUNT(*) n, COALESCE(MAX(id),0) m, MAX(updated_at) u')->first(),
                        DB::table('portfolio_likes')->selectRaw('COUNT(*) n, COALESCE(MAX(id),0) m')->first(),
                    ])));
                    break;
                case 'offres':   // offres ajoutées, modifiées ou retirées par l'administration ou la collecte
                    $out['v']['offres'] = \Illuminate\Support\Facades\Cache::remember('direct:offres', 5, fn () => md5(json_encode(
                        DB::table('job_offers')->selectRaw("COUNT(*) n, COALESCE(MAX(id),0) m, SUM(statut = 'actif') a, MAX(updated_at) u")->first())));
                    break;
                case 'plan':
                    $out['user'] = ['name' => $user->fullname, 'email' => $user->email, 'avatar' => (string) $user->avatar_url, 'plan_name' => app(PlanService::class)->forUser($user)->name];
                    $out['v']['plan'] = md5(json_encode([$user->plan, (string) $user->plan_end_date, $out['user'],
                        DB::table('abonnements')->orderBy('id')->get()->all(), \App\Support\Paiement\Devises::cadre()]));   // prix ou droits changés par l'administration

                    break;
            }
            // D-082 : documents partagés avec moi compris ; « ids » = documents encore accessibles (un éditeur ouvert ailleurs prévient).
            if ($modele = ['portfolios' => ['portfolio', 'portfolios'], 'cv' => ['cv', 'cv'], 'lettres' => ['lettre', 'lettres']][$t] ?? null) {
                $partages = DB::table('collaborateurs as c')->leftJoin($modele[1] . ' as d', 'd.id', '=', 'c.item_id')
                    ->where(['c.item_type' => $modele[0], 'c.user_id' => $uid])->orderBy('c.id')->get(['c.item_id', 'c.access_level', 'd.id', 'd.updated_at']);
                $donnes = DB::table('collaborateurs')->where(['item_type' => $modele[0], 'owner_id' => $uid])->orderBy('id')->get(['id', 'access_level']);
                $out['v'][$t] = md5($out['v'][$t] . json_encode([$partages, $donnes]));
                $out['ids'][$t] = DB::table($modele[1])->where('user_id', $uid)->pluck('id')->merge($partages->pluck('id')->filter())->map(fn ($i) => (int) $i)->values();
            }
        }

        return response()->json($out)->header('Cache-Control', 'no-store');
    }

    /** Mêmes chiffres que DashboardController (tableau de bord). */
    private function dashboard($user): array
    {
        $uid = (int) $user->id;
        $plan = app(PlanService::class)->forUser($user);

        $nbPf = (int) DB::table('portfolios')->where('user_id', $uid)->count();
        $nbCv = (int) DB::table('cv')->where('user_id', $uid)->count();
        $sharedPf = (int) DB::table('collaborateurs')->where(['item_type' => 'portfolio', 'user_id' => $uid])->count();
        $sharedCv = (int) DB::table('collaborateurs')->where(['item_type' => 'cv', 'user_id' => $uid])->count();

        return [
            'nb_portfolios' => $nbPf,
            'nb_portfolios_total' => $nbPf + $sharedPf,
            'nb_cvs_total' => $nbCv + $sharedCv,
            'nb_lettres_total' => (int) DB::table('lettres')->where('user_id', $uid)->count(),
            'nb_portfolios_max' => $plan->portfolioMax,
            'plan_name' => $plan->name,
            'jours_restants' => $plan->daysLeft,
            'expired' => (bool) $plan->expired,
        ];
    }
}
