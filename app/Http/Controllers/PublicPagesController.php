<?php

namespace App\Http\Controllers;

use App\Support\Legacy\LegacyRedirect;
use App\Support\Legacy\Runtime;
use Illuminate\Http\Request;

/** Pages publiques de l'ancien site (accueil, pages légales, aperçus de modèles) et petites API publiques. */
class PublicPagesController extends Controller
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
        $route = $request->route();
        $script = (string) $route->defaults['script'];
        // Les valeurs par défaut de la route (ex. demo=1) et ses paramètres sont transmis comme dans l'ancien routeur ($_GET).
        $params = array_map('strval', array_diff_key($route->defaults, ['script' => 1]) + $route->parameters());

        try {
            return Runtime::endpoint($script, $request, $params, $html);
        } catch (LegacyRedirect $r) {
            return redirect($r->url);
        }
    }
}
