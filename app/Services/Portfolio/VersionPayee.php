<?php

namespace App\Services\Portfolio;

use App\Models\Cv;
use App\Models\User;
use App\Services\Billing\PlanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dernière version autorisée d'un CV (D-150). Utilisée seulement quand l'administrateur bloque le téléchargement après la limite de modifications :
 * la page publique montre alors la dernière version comptée, sinon elle servirait à télécharger sans limite. Sans ce réglage : toujours la version actuelle.
 */
final class VersionPayee
{
    /** Ce qui n'est pas du contenu : toujours lu dans la ligne actuelle. */
    private const ACTUEL = ['id', 'user_id', 'slug', 'est_publie', 'desactive_admin', 'nb_modifications', 'telecharge_le', 'version_payee', 'created_at', 'updated_at', 'portfolio_id', 'doc_name'];

    /** La version actuelle devient la version autorisée. */
    public static function garder(Cv $cv): void
    {
        if (Schema::hasColumn('cv', 'version_payee') && ($l = DB::table('cv')->where('id', $cv->id)->first())) {
            DB::table('cv')->where('id', $cv->id)->update(['version_payee' => json_encode(array_diff_key((array) $l, array_flip(self::ACTUEL)), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
        }
    }

    /** Ligne à afficher sur la page publique. */
    public static function affichee(Cv $cv): array
    {
        $ligne = $cv->getAttributes();
        $proprietaire = (int) $cv->est_publie === 1 && array_key_exists('version_payee', $ligne) ? User::find($cv->user_id) : null;
        unset($ligne['version_payee']);
        if (! $proprietaire || app(PlanService::class)->forUser($proprietaire)->cvModificationLimit <= 0) {
            return $ligne;
        }
        $garde = json_decode((string) $cv->version_payee, true);
        if (! is_array($garde) || $garde === []) {
            // Payé et jamais téléchargé : la première version vue est la version comprise dans le paiement.
            self::garder($cv);
            DB::table('cv')->where('id', $cv->id)->update(['telecharge_le' => now()]);

            return $ligne;
        }
        $garde = array_intersect_key($garde, array_diff_key($ligne, array_flip(self::ACTUEL)));
        if (! empty($garde['photo_path']) && ! is_file(public_path($garde['photo_path']))) {
            $garde['photo_path'] = $ligne['photo_path'] ?? null;   // photo remplacée depuis : l'ancien fichier n'existe plus
        }

        return array_merge($ligne, $garde);
    }
}
