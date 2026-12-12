<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Legacy\LegacyRedirect;
use App\Support\Legacy\Runtime;
use Illuminate\Http\Request;

/**
 * Pages et API de l'administration portées depuis l'ancien site. L'accès est réservé aux administrateurs
 * (middleware « admin »), les permissions par rubrique sont appliquées par route (middleware « can.admin »),
 * le jeton CSRF est exigé sur toute écriture, et la logique de requêtes tourne sous le contrôle de Laravel.
 */
class LegacyAdminController extends Controller
{
    public function page(Request $request)
    {
        return $this->run($request, true);
    }

    public function api(Request $request)
    {
        return $this->run($request, false);
    }

    private function run(Request $request, bool $html)
    {
        $script = (string) $request->route()->defaults['script'];
        $params = array_map('strval', $request->route()->parameters());

        try {
            return Runtime::endpoint($script, $request, $params, $html);
        } catch (LegacyRedirect $r) {
            return redirect($r->url);
        }
    }
}
