<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Billing\QuotaRecherche;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Apprentissage\Historique;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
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
 *  GET    /api/utilisateur/opportunites/profil                 « Ce que je cherche » (métiers, villes, compétences, services, canaux)
 *  PUT    /api/utilisateur/opportunites/profil                 corriger le profil
 *  DELETE /api/utilisateur/opportunites/profil                 vider le profil
 *  POST   /api/utilisateur/opportunites/suggestion/masquer     ne plus montrer une suggestion
 *  GET    /api/utilisateur/opportunites/alertes                offres signalées par les alertes, non lues (§ 12.1)
 *  POST   /api/utilisateur/opportunites/alertes/lues           marquer les alertes comme lues
 *  GET    /api/utilisateur/opportunites/relations              demandes de mise en relation des recruteurs (§ 12.4)
 *  POST   /api/utilisateur/opportunites/relations/{id}         accepter ou refuser une demande
 */
final class OpportunitesController extends Controller
{
    public function etat(Request $request, string $id): JsonResponse
    {
        $e = preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $id) ? Chasse::etat(strtoupper($id), $request->query('depuis')) : null;

        // l'état de la limite n'est calculé qu'à la fin de la chasse (la page interroge toutes les 3 s)
        return $e ? response()->json(['success' => true, 'chasse' => $e] + ($e['termine'] ? ['quota' => QuotaRecherche::etat($request->user())] : []))->header('Cache-Control', 'private, no-store')
            : response()->json(['success' => false, 'erreur' => 'introuvable', 'message' => 'Recherche introuvable.'], 404);
    }

    public function plus(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = self::args($request);
        $uid = (int) $request->user()->id;
        $quota = QuotaRecherche::etat($request->user());
        if ($quota['motif'] !== null) {
            return response()->json(['success' => true, 'chasses' => [], 'quota' => $quota]);
        }
        $norm = \App\Services\Opportunites\Noyau\Texte::normaliser($q);
        $avant = Historique::pret() ? (int) DB::table('recherches_historique')->where(['user_id' => $uid, 'requete_norm' => $norm, 'pays' => $pays])
            ->where('created_at', '>=', now()->subMinutes(30))->max('palier') : 0;
        $palier = min(max(1, Reglages::entier('paliers_max')), max(1, $avant) + 1);
        $chasses = Lancement::chasses($uid, $q, $lieu, $pays, $cat, $palier);
        if (! $request->boolean('auto')) {   // suite lancée par le site (D-164) : la personne ne s'est plainte de rien
            DB::table('actions_journal')->insert(['user_id' => $uid, 'chasse_id' => null, 'type' => 'relance', 'created_at' => now()]);   // signal d'insatisfaction
            ProfilRecherche::relance($uid);   // § 11 : canaux des offres montrées sans clic −0,1
        }
        if ($q !== '') {
            Historique::enregistrer($uid, $q, $pays, $cat, $lieu, 0, null, $palier);
        }

        return response()->json(['success' => true, 'palier' => $palier, 'chasses' => $chasses, 'quota' => QuotaRecherche::etat($request->user()),
            'message' => 'Je cherche plus loin : synonymes, pays entier, autres réseaux.']);
    }

    public function historique(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'recherches' => Historique::recentes((int) $request->user()->id)])->header('Cache-Control', 'private, no-store');
    }

    public function viderHistorique(Request $request): JsonResponse
    {
        $uid = (int) $request->user()->id;
        if ($request->has('requete')) {   // une seule recherche
            $v = array_map(static fn ($k) => is_string($x = $request->input($k)) ? $x : '', ['requete', 'pays', 'service', 'ville']);

            return response()->json(['success' => true, 'supprimees' => Historique::retirer($uid, ...$v)]);
        }

        return response()->json(['success' => true, 'supprimees' => Historique::vider($uid)]);
    }

    public function profil(Request $request): JsonResponse
    {
        $p = ProfilRecherche::charger((int) $request->user()->id);

        return $p === null ? self::sansProfil() : response()->json(['success' => true, 'profil' => ProfilRecherche::pourAffichage($p)])->header('Cache-Control', 'private, no-store');
    }

    public function modifierProfil(Request $request): JsonResponse
    {
        $d = [];
        foreach (['metiers', 'competences', 'villes', 'services', 'canaux', 'pays_ouverts'] as $k) {
            if ($request->has($k)) {
                $d[$k] = array_values(array_filter((array) $request->input($k), 'is_string'));
            }
        }
        foreach (['alertes_actives', 'alertes_email', 'visible_recruteurs'] as $k) {
            if ($request->has($k)) {
                $d[$k] = (bool) $request->boolean($k);
            }
        }
        foreach (['pays', 'niveau'] as $k) {
            if ($request->has($k)) {
                $d[$k] = (string) $request->input($k);
            }
        }
        $p = ProfilRecherche::modifier((int) $request->user()->id, $d);

        return $p === null ? self::sansProfil() : response()->json(['success' => true, 'profil' => ProfilRecherche::pourAffichage($p), 'message' => 'Profil enregistré.']);
    }

    public function viderProfil(Request $request): JsonResponse
    {
        return ProfilRecherche::vider((int) $request->user()->id) ? response()->json(['success' => true, 'message' => 'Profil vidé.']) : self::sansProfil();
    }

    public function masquerSuggestion(Request $request): JsonResponse
    {
        ProfilRecherche::masquerSuggestion((int) $request->user()->id, (string) $request->input('cle', ''));

        return response()->json(['success' => true]);
    }

    public function alertes(Request $request): JsonResponse
    {
        return response()->json(['success' => true] + \App\Services\Opportunites\Relation\Alertes::nonLues((int) $request->user()->id))->header('Cache-Control', 'private, no-store');
    }

    public function alertesLues(Request $request): JsonResponse
    {
        \App\Services\Opportunites\Relation\Alertes::marquerLues((int) $request->user()->id);

        return response()->json(['success' => true]);
    }

    public function relations(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'demandes' => \App\Services\Opportunites\Relation\DepotOffre::demandesCandidat((int) $request->user()->id)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function repondreRelation(Request $request, int $id): JsonResponse
    {
        $accepte = $request->input('reponse') === 'accepter';
        $ok = \App\Services\Opportunites\Relation\DepotOffre::repondre((int) $request->user()->id, $id, $accepte);

        return response()->json(['success' => $ok, 'message' => ! $ok ? 'Cette demande n\'est plus en attente.'
            : ($accepte ? 'Demande acceptée : le recruteur voit maintenant tes coordonnées, et tu vois les siennes.' : 'Demande refusée.')]);
    }

    private static function sansProfil(): JsonResponse
    {
        return response()->json(['success' => false, 'erreur' => 'compte', 'message' => 'Crée ton compte pour que la plateforme retienne ce que tu cherches.'], 403);
    }

    /** @return array{0:string,1:string,2:string,3:string} */
    public static function args(Request $r): array
    {
        return [mb_substr(trim((string) $r->input('q', '')), 0, 120), mb_substr(trim((string) $r->input('lieu', '')), 0, 80),
            JobSearchEngine::country((string) $r->input('pays', 'ALL'), true), Services::cle((string) $r->input('cat', 'tout'))];
    }
}
