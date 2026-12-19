<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Apprentissage\Apprentissage;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Clients\SerpApiClient;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Un chercheur dans une chasse (§ 9.2 point 6) : pour chaque formule du plan, budget → appel → pipeline → apprentissage.
 * S'arrête dès que la chasse est terminée (objectif, durée, budget). La dernière tâche finie termine la chasse.
 */
final class TacheChercheur implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 50;

    /** @param  list<int>  $formules */
    public function __construct(public readonly int $chasseId, public readonly string $chercheur, public readonly array $formules)
    {
    }

    public function handle(): void
    {
        try {
            $this->chercher();
        } catch (\Throwable $e) {
            Log::error('Détecteur : chercheur ' . $this->chercheur . ' (chasse #' . $this->chasseId . ') : ' . $e->getMessage());
        } finally {
            Chasse::canal($this->chasseId, $this->chercheur, true);
            DB::table('chasses')->where('id', $this->chasseId)->where('taches_restantes', '>', 0)->update(['taches_restantes' => DB::raw('taches_restantes - 1')]);
            if ((int) DB::table('chasses')->where('id', $this->chasseId)->value('taches_restantes') <= 0) {
                Chasse::terminer($this->chasseId, 'fini');
            }
        }
    }

    private function chercher(): void
    {
        $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
        $chercheur = Chercheurs::get($this->chercheur);
        if (! $ch || ! $chercheur) {
            return;
        }
        $c = Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []);
        $service = Services::get($c->service);
        foreach ($this->formules as $fid) {
            if (Chasse::doitSArreter($this->chasseId)) {
                return;
            }
            $f = DB::table('formules')->where('id', $fid)->first();
            $req = $f ? $chercheur->requete($f, $c, $service) : null;
            if ($req === null) {
                continue;
            }
            $rep = SerpApiClient::chercher($req, $this->chasseId, $ch->user_id ? (int) $ch->user_id : null);
            if ($rep['erreur'] === 'budget') {
                Chasse::terminer($this->chasseId, 'budget');

                return;
            }
            if ($rep['reponse'] === null) {
                continue;
            }
            $resultats = $chercheur->interpreter($rep['reponse'], $req);
            $valides = 0;
            $bonnes = 0;
            $trouvees = 0;
            foreach ($resultats as $r) {
                $p = Pipeline::traiter($r, $c, $this->chasseId);
                if (! $p['valide']) {
                    continue;
                }
                $valides++;
                $trouvees++;
                if ($p['nouvelle'] && $p['note'] >= 60) {
                    $bonnes++;
                }
                if ($p['nouvelle']) {
                    Apprentissage::noterSite($r->url, $c->pays);
                }
            }
            $nouvelles = (int) DB::table('chasse_offres')->where('chasse_id', $this->chasseId)->where('nouvelle', true)->count();
            DB::table('chasses')->where('id', $this->chasseId)->update([
                'offres_trouvees' => DB::raw('offres_trouvees + ' . $trouvees), 'offres_nouvelles' => $nouvelles, 'updated_at' => now(),
            ]);
            if (! $rep['cache']) {
                Apprentissage::apresAppel($req->formuleId, $this->chercheur, $c->pays, $c->service, count($resultats), $valides, $bonnes);
            }
        }
    }
}
