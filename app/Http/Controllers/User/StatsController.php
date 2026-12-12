<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Support\Legacy\LegacyRedirect;
use App\Support\Legacy\Runtime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Statistiques, page sociale, « j'aime » : la logique de requêtes héritée tourne sous le contrôle de Laravel (voir Runtime). */
class StatsController extends Controller
{
    use BuildsShell;

    public function page(Request $request)
    {
        return $this->legacyPage($request, 'stats', 'user.stats');
    }

    public function social(Request $request)
    {
        return $this->legacyPage($request, 'social', 'user.social');
    }

    public function ajax(Request $request)
    {
        return Runtime::endpoint('stats_ajax', $request);
    }

    public function chartData(Request $request)
    {
        return Runtime::endpoint('stats_chart_data', $request);
    }

    public function dashboardStats(Request $request)
    {
        return Runtime::endpoint('dashboard_stats', $request);
    }

    public function like(Request $request)
    {
        return Runtime::endpoint('portfolio_like', $request);
    }

    private function legacyPage(Request $request, string $script, string $view)
    {
        $shell = $this->shell($request->user());
        try {
            $vars = Runtime::page($script, $request);
        } catch (LegacyRedirect $r) {
            return redirect($r->url);
        }
        if (Runtime::$exited) { // le script a répondu lui-même (ex. ?ajax=1 => JSON)
            $resp = response(Runtime::$output, Runtime::$status ?: 200);
            foreach (Runtime::$headers as $h => $v) {
                $resp->headers->set($h, $v);
            }

            return $resp;
        }
        // Les clés internes du script n'écrasent pas les variables de la page.
        unset($vars['pdo'], $vars['request']);

        return response()->view($view, $vars + $shell + [
            'user_initials' => $shell['initials'], 'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
        ]);
    }
}
