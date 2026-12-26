<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D-082 — Administration en direct : empreinte des données affichées par une page. Elle change dès qu'une ligne est ajoutée,
 * modifiée ou supprimée, quel que soit l'appareil ; la page remplace alors ses zones (public/js/ph-admin-live.js).
 * Seule l'empreinte est renvoyée, jamais une donnée. Le droit de la page elle-même est exigé.
 */
class AdminLiveController extends Controller
{
    /** page => [droit exigé, tables affichées] */
    public const PAGES = [
        'dashboard' => ['dashboard', ['users', 'portfolios', 'cv']],
        'users' => ['users', ['users', 'abonnements']],
        'portfolios' => ['portfolios', ['portfolios', 'cv', 'users']],
        'payment-methods' => ['payment-methods', ['moyens_paiements']],
        'retrait' => ['retrait', ['retraits']],
        'subscriptions' => ['subscriptions', ['abonnements']],
        'templates' => ['templates', ['templates', 'cv_templates']],
        'diffusion' => ['diffusion', ['broadcasts', 'broadcast_recipients']],
    ];

    public function version(Request $request, string $page)
    {
        [$droit, $tables] = self::PAGES[$page] ?? abort(404);
        $droits = $request->user()->permissions()->pluck('permission');
        abort_if($droits->isNotEmpty() && ! $droits->contains($droit), 403);

        // 2 secondes en mémoire : plusieurs administrateurs connectés ne multiplient pas les lectures.
        $v = Cache::remember('admin-direct:' . $page, 2, fn () => md5(implode('|', array_map([self::class, 'empreinte'], $tables))));

        return response()->json(['success' => true, 'v' => $v])->header('Cache-Control', 'no-store');
    }

    private static function empreinte(string $table): string
    {
        try {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                return $table . ':' . (DB::selectOne("CHECKSUM TABLE `$table`")->Checksum ?? '');
            }

            return $table . ':' . md5(json_encode(DB::table($table)->orderBy('id')->get()));
        } catch (\Throwable) {
            return $table . ':absente';
        }
    }
}
