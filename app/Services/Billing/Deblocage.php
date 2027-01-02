<?php

namespace App\Services\Billing;

use App\Models\Collaborateur;
use App\Models\Cv;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ce document, dans ce modèle, est-il payé ? (D-149) Même règle que le téléchargement (CvService::prepareDownload) et la publication,
 * appliquée par le serveur à chaque aperçu : un document non débloqué porte le filigrane, quel que soit l'écran qui le demande.
 * L'identifiant et le modèle viennent du navigateur : ils sont toujours recoupés avec la base.
 */
final class Deblocage
{
    public static function cv(User $acteur, int $cvId, int $modeleId): bool
    {
        [$cv, $proprietaire, $collab] = self::document(Cv::class, 'cv', $acteur, $cvId);
        $plan = app(PlanService::class)->forUser($proprietaire);
        $prix = self::prixModele('cv_templates', $modeleId);
        if ($prix === null || $prix > $plan->price || Brouillons::horsFormule($proprietaire, 'cv', (int) ($cv->id ?? 0))) {
            return false;
        }
        if ($plan->price <= 0) {
            $paye = ! $cv || (int) $cv->est_publie !== 1 ? null : (int) ($cv->modele_paye_id ?? $cv->template_id);
            if ($paye !== $modeleId) {
                return false;
            }
        }
        // Modifications de la formule toutes utilisées : la nouvelle version ne se télécharge pas, son aperçu reste un brouillon.
        $limite = (int) $plan->cvModificationLimit;
        $change = $cv && $cv->telecharge_le !== null && $cv->updated_at !== null && strtotime((string) $cv->updated_at) > strtotime((string) $cv->telecharge_le);

        return ! ($limite > 0 && $change && (int) ($collab ? $collab->nb_modifications : $cv->nb_modifications) >= $limite);
    }

    /** @param  string  $fichier  nom du modèle affiché (« nova », « doree »…) */
    public static function portfolio(User $acteur, int $portfolioId, string $fichier): bool
    {
        $modele = DB::table('templates')->get(['id', 'file_path'])->first(fn ($t) => pathinfo((string) $t->file_path, PATHINFO_FILENAME) === $fichier);
        if (! $modele) {
            return false;
        }
        [$portfolio, $proprietaire] = self::document(Portfolio::class, 'portfolio', $acteur, $portfolioId);
        $plan = app(PlanService::class)->forUser($proprietaire);
        $prix = self::prixModele('templates', (int) $modele->id);
        if ($prix === null || $prix > $plan->price || Brouillons::horsFormule($proprietaire, 'portfolio', (int) ($portfolio->id ?? 0))) {
            return false;
        }

        return $plan->price > 0 || ($portfolio && (int) $portfolio->est_publie === 1 && (int) $portfolio->template_id === (int) $modele->id);
    }

    /** Document de l'acteur ou partagé avec lui ; sinon il compte comme un nouveau document de l'acteur. */
    private static function document(string $classe, string $type, User $acteur, int $id): array
    {
        $doc = $id > 0 ? $classe::find($id) : null;
        if (! $doc || (int) $doc->user_id === (int) $acteur->id) {
            return [$doc, $acteur, null];
        }
        $collab = Collaborateur::where(['item_type' => $type, 'item_id' => $id, 'user_id' => $acteur->id])->first();
        $proprietaire = $collab ? User::find($doc->user_id) : null;

        return $proprietaire ? [$doc, $proprietaire, $collab] : [null, $acteur, null];
    }

    /** Prix de la formule à laquelle le modèle appartient ; null = modèle inconnu. */
    private static function prixModele(string $table, int $id): ?float
    {
        $m = DB::table($table)->leftJoin('abonnements as a', 'a.id', '=', $table . '.abonnement_id')->where($table . '.id', $id)->first(['a.prix']);

        return $m ? (float) $m->prix : null;
    }
}
