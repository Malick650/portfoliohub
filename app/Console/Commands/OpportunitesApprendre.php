<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Apprentissage horaire du détecteur (§ 11), à partir de la base seulement (aucun appel externe, test 8) :
 * rendement de chaque chercheur × pays × service recalculé sur ses offres valides, formules sans rendement désactivées.
 */
final class OpportunitesApprendre extends Command
{
    protected $signature = 'opportunites:apprendre';

    protected $description = "Détecteur d'opportunités : recalcul des rendements (aucun appel externe)";

    public function handle(): int
    {
        if (! Schema::hasTable('stats_chercheurs')) {
            return self::SUCCESS;
        }
        $n = 0;
        foreach (DB::table('stats_chercheurs')->where('appels', '>', 0)->get() as $s) {
            $total = (float) $s->succes + (float) $s->echecs;
            DB::table('stats_chercheurs')->where('id', $s->id)->update([
                'rendement' => $total > 0 ? round((float) $s->succes / $total, 3) : 0, 'maj_le' => now(),
            ]);
            $n++;
        }
        DB::table('formules')->where('origine', '<>', 'base')->where('utilisations', '>=', 8)->where('rendement', '<', 0.05)->update(['actif' => false]);
        $this->info("Rendements recalculés : $n.");
        // profils de recherche (§ 11) : poids × 0,98 chaque semaine ; impressions gardées 90 jours (réglage des poids du classement)
        $profils = \App\Services\Opportunites\Apprentissage\ProfilRecherche::decroitre();
        if (Schema::hasTable('impressions')) {
            DB::table('impressions')->where('jour', '<', now()->subDays(90)->toDateString())->delete();
        }
        $this->info("Profils mis à jour (décroissance hebdomadaire) : $profils.");
        // alertes restées en attente (§ 12.1) : un message groupé dès que 6 h sont passées depuis le précédent
        $this->info('Messages d\'alertes regroupés : ' . \App\Services\Opportunites\Relation\Alertes::regrouperTout() . '.');
        // référentiel des intitulés et métiers qui montent (§ 10 ter), sans appel externe
        \App\Services\Opportunites\Classement\Intitules::rattraper();
        $this->info('Nouveaux métiers détectés : ' . \App\Services\Opportunites\Classement\Intitules::apprendre()
            . ' ; tendances calculées : ' . \App\Services\Opportunites\Classement\Tendances::calculer() . '.');

        return self::SUCCESS;
    }
}
