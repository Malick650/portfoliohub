<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Sources\PagesListe;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Suite de la découverte des pages de liste (D-048), lancée par une chasse quand il reste des sites du pays à examiner :
 * lectures gratuites seulement, 40 s au plus, sans retarder la fin de la chasse. Les sites trouvés seront lus dès la chasse suivante.
 */
final class TacheDecouverteListes implements ShouldQueue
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
            if (! $ch) {
                return;
            }
            $c = Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []);
            $fin = microtime(true) + 40;
            foreach (PagesListe::aDecouvrir($c, 8) as $s) {
                if (microtime(true) > $fin) {
                    break;
                }
                PagesListe::decouvrir($s, $c, $fin);
            }
        } catch (\Throwable $e) {
            Log::warning('Détecteur : découverte des pages de liste (chasse #' . $this->chasseId . ') : ' . $e->getMessage());
        }
    }

    /** Lancée au plus une fois par chasse. */
    public static function lancer(int $chasseId): void
    {
        self::dispatch($chasseId)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
    }
}
