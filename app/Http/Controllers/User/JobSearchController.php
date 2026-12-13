<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Jobs\JobSearchEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recherche d'offres de la page « Offres d'emploi » :
 *  GET  /api/utilisateur/offres/recherche?q=&lieu=&pays=&cat=&page=  → base locale, réponse immédiate (+ stale : collecte utile)
 *       cat = tout (défaut) | emploi | stage | bourse (app/Services/Jobs/Categories/)
 *  POST /api/utilisateur/offres/collecte  { q, lieu, pays, cat } → SerpApi (Google Jobs + répertoire de sites), puis base locale à jour
 *  GET  /api/utilisateur/offres/enregistrees                     → offres marquées d'une étoile
 *  GET  /api/utilisateur/offres/recommandees?pays=               → offres qui correspondent aux métiers des CV de l'utilisateur
 */
class JobSearchController extends Controller
{
    private function args(Request $r): array
    {
        return [mb_substr(trim((string) $r->input('q', '')), 0, 120), mb_substr(trim((string) $r->input('lieu', '')), 0, 80),
            JobSearchEngine::country((string) $r->input('pays', 'ALL'), true),   // « ALL » = tous les pays
            \App\Services\Jobs\Categories\Categories::cle((string) $r->input('cat', 'tout'))];
    }

    public function search(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = $this->args($request);
        $page = max(1, min(50, (int) $request->input('page', 1)));

        return response()->json(['success' => true] + JobSearchEngine::search($q, $lieu, $pays, $page, (int) $request->user()->id, $cat));
    }

    public function collect(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = $this->args($request);
        $c = JobSearchEngine::collect($q, $lieu, $pays, false, $cat);

        return response()->json(['success' => true, 'collect' => $c] + JobSearchEngine::search($q, $lieu, $pays, 1, (int) $request->user()->id, $cat));
    }

    /** Détail d'une offre, avec la description complète lue sur la page d'origine si seul un extrait est connu. */
    public function detail(Request $request, int $id): JsonResponse
    {
        $o = JobSearchEngine::detail($id, (int) $request->user()->id);

        return $o ? response()->json(['success' => true, 'offer' => $o]) : response()->json(['success' => false], 404);
    }

    /** « Recommandées pour vous » : métiers (titre du poste) et ville des CV de l'utilisateur. */
    public function recommended(Request $request): JsonResponse
    {
        return response()->json(['success' => true] + JobSearchEngine::recommended((int) $request->user()->id, JobSearchEngine::country((string) $request->input('pays', 'ALL'), true)));
    }

    public function saved(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'offers' => JobSearchEngine::saved((int) $request->user()->id)]);
    }
}
