<?php

namespace App\Http\Controllers;

use App\Services\Accueil\Ecrans;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Démonstrations de la page d'accueil (D-058) : pages isolées montrées dans des iframes, et les aperçus qu'elles affichent.
 * Publiques, sans donnée d'utilisateur, jamais indexées ; mises en cache par le navigateur quelques minutes.
 */
class AccueilDemoController extends Controller
{
    /** GET /accueil/demo/{ecran} : le vrai écran (balisage et styles), joué par public/js/accueil-ecran.js. */
    public function ecran(string $ecran): Response
    {
        $def = Ecrans::definition($ecran);
        $html = view('accueil.ecran', [
            'ecran' => $ecran,
            'def' => $def,
            'styles' => Ecrans::styles($def['vues']),
            'balisage' => Ecrans::balisage($ecran),
            'donnees' => Ecrans::donnees($ecran),
        ])->render();

        return $this->page($html, 'text/html; charset=utf-8');
    }

    /** GET /accueil/demo/cv/apercu/{slug} : le modèle de CV rendu comme dans l'éditeur, avec le CV fictif. */
    public function cvApercu(string $slug): Response
    {
        $html = Ecrans::apercuCv($slug);
        if ($html === null || $html === '') { abort(404); }

        return $this->page($html, 'text/html; charset=utf-8');
    }

    /** GET /accueil/demo/cv/style/{cle}?r={réglages JSON} : styles de mise en forme du modèle (ceux de l'éditeur). */
    public function cvStyle(Request $request, string $cle): Response
    {
        $r = json_decode((string) $request->query('r', '{}'), true);

        return $this->page((string) json_encode(Ecrans::styleCv($cle, $r), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'application/json');
    }

    /** GET /accueil/demo/lettre/apercu?etape=0..3&accent=#rrggbb&police=… : la lettre fictive, rendue comme dans l'éditeur. */
    public function lettreApercu(Request $request): Response
    {
        $html = Ecrans::apercuLettre((int) $request->query('etape', 0), (string) $request->query('accent', ''), (string) $request->query('police', ''));

        return $this->page($html, 'text/html; charset=utf-8');
    }

    private function page(string $corps, string $type): Response
    {
        return response($corps, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=600',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
