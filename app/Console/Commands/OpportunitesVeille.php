<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Billing\PlanDroits;
use App\Services\Billing\QuotaRecherche;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Budget\ComptesCles;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Recherche\Lancement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Recherche du soir (23/12/2026) : « même quand vous dormez, nous cherchons ».
 * Pour chaque compte dont le plan permet la recherche en direct ET les alertes : une recherche sur son dernier métier cherché
 * (sinon celui de son CV), avec les appels du jour qu'il n'a PAS utilisés. Les limites du plan et de l'API restent strictes.
 */
class OpportunitesVeille extends Command
{
    protected $signature = 'opportunites:veille';

    protected $description = 'Lance la recherche du soir pour les abonnés (dans la limite de leurs appels)';

    public function handle(): int
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('recherches_historique') || ! Schema::hasTable('chasses')) {
            return self::SUCCESS;
        }
        // part du mois écoulée : le soir, on ne prend jamais d'avance sur le quota mensuel (du compte comme de l'API)
        $part = (int) date('j') / (int) date('t');
        $cap = QuotaRecherche::capacite();
        if ($cap['mois'] !== null && (int) DB::table('api_keys')->where('provider', 'serpapi')->where('mois', date('Y-m'))->sum('mois_appels') >= $cap['mois'] * $part) {
            $this->info('Quota du mois de l’API en avance : pas de recherche ce soir.');

            return self::SUCCESS;
        }
        // nombre de recherches que le budget restant du jour peut payer : en lancer plus ne ferait qu'encombrer la file
        $restant = min($cap['jour'] ?? PHP_INT_MAX, Reglages::entier('serp_global_jour')) - ComptesCles::totalDuJour('serpapi');
        $max = intdiv(max(0, $restant), max(1, Reglages::entier('serp_par_chasse')));
        $ids = DB::table('recherches_historique')->where('created_at', '>=', now()->subDays(30))->distinct()->pluck('user_id');
        if (Schema::hasTable('cv')) {
            $ids = $ids->concat(DB::table('cv')->where('updated_at', '>=', now()->subDays(30))->distinct()->pluck('user_id'));
        }
        $n = 0;
        // ordre au hasard : quand le budget ne suffit pas pour tous, ce ne sont pas toujours les mêmes qui sont servis
        foreach ($ids->map(fn ($i) => (int) $i)->unique()->shuffle() as $id) {
            if ($n >= $max) {
                break;
            }
            try {
                $user = User::find($id);
                if (! $user || (int) ($user->is_guest ?? 0) === 1 || (int) ($user->is_blocked ?? 0) === 1) {
                    continue;
                }
                $d = PlanDroits::pour($user);
                if (! $d['offres_temps_reel'] || ! $d['offres_alertes'] || QuotaRecherche::reste($user) <= 0) {
                    continue;
                }
                if (QuotaRecherche::utilise($id)['mois'] >= QuotaRecherche::limites($user, $cap)['mois'] * $part) {
                    continue;
                }
                $h = DB::table('recherches_historique')->where('user_id', $id)->where('requete', '<>', '')->where('pays', '<>', 'ALL')
                    ->orderByDesc('id')->first();
                if ($h) {
                    [$q, $ville, $pays, $cat] = [(string) $h->requete, (string) $h->ville, (string) $h->pays, (string) $h->service];
                } else {
                    $p = JobSearchEngine::profile($id);
                    [$q, $ville, $pays, $cat] = [(string) (reset($p['titres']) ?: ''), '', (string) ($p['pays'] ?? ''), 'emploi'];
                }
                if ($q === '' || $pays === '' || $pays === 'ALL') {
                    continue;
                }
                $palier = Lancement::palierSuivant($q, $ville, $pays, $cat);
                $n += Lancement::chasses($id, $q, $ville, $pays, $cat, $palier) === [] ? 0 : 1;
            } catch (\Throwable $e) {
                Log::warning('Recherche du soir : compte #' . $id . ' : ' . $e->getMessage());
            }
        }
        $this->info($n . ' recherche(s) lancée(s).');

        return self::SUCCESS;
    }
}
