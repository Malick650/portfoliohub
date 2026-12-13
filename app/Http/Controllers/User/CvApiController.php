<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Portfolio\CvPreviewService;
use App\Services\Portfolio\CvService;
use Illuminate\Http\Request;

class CvApiController extends Controller
{
    public function save(Request $request, CvService $service)
    {
        $data = $request->json()->all();
        if (! $data) {
            return response()->json(['success' => false, 'message' => 'Données invalides']);
        }

        return response()->json($service->save($request->user(), $data));
    }

    /**
     * Aperçu en direct : renvoie le HTML du vrai modèle rendu avec les données non enregistrées de l'éditeur.
     * Aucune écriture en base, aucune écriture de fichier. Voir CvPreviewService.
     */
    public function preview(Request $request, CvPreviewService $preview)
    {
        $data = $request->json()->all();
        if (! $data) {
            return response()->json(['success' => false, 'message' => 'Données invalides'], 422);
        }
        $t0 = microtime(true);
        $result = $preview->render($request->user(), $data);
        if (! $result['success']) {
            return response()->json($result, 422);
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);

        return response($result['html'], 200, [
            // Visible dans l'onglet Réseau des outils de développement (colonne « Temps » → Server-Timing) : sert à diagnostiquer la lenteur.
            'Server-Timing' => 'render;dur=' . $ms,
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
            'X-CV-Template' => $result['template'],
        ]);
    }

    /** « Renommer » : change le nom du document (sans toucher au reste du CV). */
    public function rename(Request $request, CvService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->rename($request->user(), (int) ($data['cv_id'] ?? 0), (string) ($data['name'] ?? '')));
    }

    /** « Dupliquer » : copie complète d'un CV du propriétaire (mêmes quotas que la création). */
    /** « Supprimer » (menu ⋮ de « Mes CV ») : mêmes règles que la page Statistiques, voir CvService::delete. */
    public function delete(Request $request, CvService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->delete($request->user(), (int) ($data['cv_id'] ?? 0)));
    }

    public function duplicate(Request $request, CvService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->duplicate($request->user(), (int) ($data['cv_id'] ?? 0)));
    }

    /** « Télécharger » (D-036) : contrôles d'abonnement, puis adresse d'impression de la page publique. */
    public function download(Request $request, CvService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->prepareDownload($request->user(), (int) ($data['cv_id'] ?? 0)));
    }
}
