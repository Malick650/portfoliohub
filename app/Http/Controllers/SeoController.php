<?php

namespace App\Http\Controllers;

use App\Services\Seo\Guides;
use App\Services\Seo\Metiers;
use App\Services\Seo\PaysEmploi;
use App\Support\Seo\Referencement;

/** Pages ouvertes aux moteurs de recherche et fichiers qui leur sont destinés (D-097). */
class SeoController extends Controller
{
    public function guide(string $cle)
    {
        abort_unless(isset(Guides::tous()[$cle]), 404);

        return response()->view('public.guide', ['cle' => $cle, 'g' => Guides::tous()[$cle], 'metiers' => Metiers::tous()]);
    }

    /** Offres d'emploi d'un pays (D-116). Trop peu d'annonces : la page reste ouverte aux visiteurs, pas aux moteurs. */
    public function pays(string $pays)
    {
        $r = response()->view('public.guide', ['cle' => 'offres-d-emploi/' . $pays, 'g' => PaysEmploi::guide($pays), 'metiers' => Metiers::tous()]);

        return PaysEmploi::annoncee($pays) ? $r : $r->header('X-Robots-Tag', 'noindex, follow');
    }

    /** Sommaire de tous les guides, exemples et pays : chaque page est à un clic. */
    public function sommaire()
    {
        return response()->view('public.sommaire', ['guides' => Guides::tous(), 'metiers' => Metiers::tous(), 'cle' => 'guides']);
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

    /** Clé publique d'IndexNow : prouve à Bing que les pages annoncées sont les nôtres. */
    public function indexnow()
    {
        return $this->texte(\App\Services\Seo\IndexNow::cle(), 'text/plain');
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
