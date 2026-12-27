<?php

namespace App\Http\Controllers;

use App\Services\Seo\Guides;
use App\Services\Seo\Metiers;
use App\Support\Seo\Referencement;

/** Pages ouvertes aux moteurs de recherche et fichiers qui leur sont destinés (D-097). */
class SeoController extends Controller
{
    public function guide(string $cle)
    {
        abort_unless(isset(Guides::tous()[$cle]), 404);

        return response()->view('public.guide', ['cle' => $cle, 'g' => Guides::tous()[$cle], 'metiers' => Metiers::tous()]);
    }

    /** Page « Modèles » : toutes les gammes (D-104). */
    public function modeles()
    {
        return response()->view('public.modeles', ['sections' => \App\Services\Seo\Galerie::sections(), 'metiers' => Metiers::tous(), 'cle' => 'modeles']);
    }

    /** Un CV ou une lettre d'exemple, en vrai texte, pour les cartes des pages publiques (D-105). */
    public function vrai(string $type, string $modele)
    {
        $html = \App\Services\Seo\Galerie::feuille($type, $modele);
        abort_if($html === '', 404);

        // « private » : la réponse porte un cookie de session, aucun relais (CDN) ne doit la partager entre visiteurs.
        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'private, max-age=86400', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function metier(string $metier)
    {
        abort_unless(isset(Metiers::tous()[$metier]), 404);

        return response()->view('public.metier', ['cle' => $metier, 'm' => Metiers::tous()[$metier], 'metiers' => Metiers::tous()]);
    }

    public function robots()
    {
        return $this->texte(Referencement::robots(), 'text/plain');
    }

    public function plan()
    {
        return $this->texte(Referencement::plan(), 'application/xml');
    }

    public function llms()
    {
        return $this->texte(Referencement::llms(), 'text/plain');
    }

    private function texte(string $t, string $type)
    {
        return response($t, 200, ['Content-Type' => $type . '; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
