<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Eclaireur\Eclaireur;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Sources\Recolte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Éclaireur d'une chasse (§ 8.2) : tâche à part, la chasse ne l'attend pas (elle ne compte pas dans taches_restantes).
 * Un appel d'IA pris sur le budget d'IA de la chasse ; les sites et chaînes proposés sont vérifiés gratuitement ensuite.
 */
final class TacheEclaireur implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 50;

    public function __construct(public readonly int $chasseId)
    {
    }

    public function handle(): void
    {
        try {
            $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
            if (! $ch || ! Budget::reserverIa($this->chasseId)) {
                return;
            }
            $c = Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []);
            $r = Eclaireur::proposer($c, $this->chasseId);
            foreach (array_chunk(Recolte::reserverVerifications($r['a_verifier'], $this->chasseId, true), 5) as $lot) {
                TacheVerificationSources::dispatch($this->chasseId, $lot)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
            }
        } catch (\Throwable $e) {
            Log::error('Détecteur : éclaireur (chasse #' . $this->chasseId . ') : ' . $e->getMessage());
        }
    }
}
