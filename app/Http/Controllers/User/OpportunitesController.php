<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Apprentissage\Historique;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Recherche\Lancement;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API du détecteur d'opportunités pour les utilisateurs inscrits (§ 13.1). Réponses filtrées : aucun nom de fournisseur,
 * aucune formule, aucun coût. Aucune de ces routes ne fait d'appel externe : les chasses tournent dans la file.
 *  GET    /api/utilisateur/opportunites/chasse/{id}?depuis=   état d'une chasse et nombre d'offres nouvelles
 *  POST   /api/utilisateur/opportunites/plus                   « Chercher plus loin » : palier suivant de la même recherche
 *  GET    /api/utilisateur/opportunites/historique             recherches récentes de l'utilisateur
 *  DELETE /api/utilisateur/opportunites/historique             vider l'historique
 */
final class OpportunitesController extends Controller
{
    public function etat(Request $request, string $id): JsonResponse
    {
        $e = preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $id) ? Chasse::etat(strtoupper($id), $request->query('depuis')) : null;

        return $e ? response()->json(['success' => true, 'chasse' => $e])->header('Cache-Control', 'private, no-store')
            : response()->json(['success' => false, 'erreur' => 'introuvable', 'message' => 'Recherche introuvable.'], 404);
    }

    public function plus(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = self::args($request);
        $uid = (int) $request->user()->id;
        $norm = \App\Services\Opportunites\Noyau\Texte::normaliser($q);
        $avant = Historique::pret() ? (int) DB::table('recherches_historique')->where(['user_id' => $uid, 'requete_norm' => $norm, 'pays' => $pays])
            ->where('created_at', '>=', now()->subMinutes(30))->max('palier') : 0;
        $palier = min(max(1, Reglages::entier('paliers_max')), max(1, $avant) + 1);
        $chasses = Lancement::chasses($uid, $q, $lieu, $pays, $cat, $palier);
        DB::table('actions_journal')->insert(['user_id' => $uid, 'chasse_id' => null, 'type' => 'relance', 'created_at' => now()]);   // signal d'insatisfaction
        if ($q !== '') {
            Historique::enregistrer($uid, $q, $pays, $cat, $lieu, 0, null, $palier);
        }

        return response()->json(['success' => true, 'palier' => $palier, 'chasses' => $chasses,
            'message' => 'Je cherche plus loin : synonymes, pays entier, autres réseaux.']);
    }

    public function historique(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'recherches' => Historique::recentes((int) $request->user()->id)])->header('Cache-Control', 'private, no-store');
    }

    public function viderHistorique(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'supprimees' => Historique::vider((int) $request->user()->id)]);
    }

    /** @return array{0:string,1:string,2:string,3:string} */
    public static function args(Request $r): array
    {
        return [mb_substr(trim((string) $r->input('q', '')), 0, 120), mb_substr(trim((string) $r->input('lieu', '')), 0, 80),
            JobSearchEngine::country((string) $r->input('pays', 'ALL'), true), Services::cle((string) $r->input('cat', 'tout'))];
    }
}
