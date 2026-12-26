<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Noyau\Comprehension;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Orchestration\Planificateur;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Tâche de chasse (§ 9.2) : compréhension, plan des requêtes payantes (Thompson), puis une TacheChercheur par chercheur,
 * et une TacheLectures pour les lectures gratuites (sites lus directement, ATS, ReliefWeb).
 * Ne garde aucun état en mémoire : tout est en base, n'importe quel serveur peut reprendre la suite.
 */
final class TacheChasse implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public int $timeout = 50;

    public function __construct(public readonly int $chasseId)
    {
    }

    public function handle(): void
    {
        $pris = DB::table('chasses')->where('id', $this->chasseId)->where('statut', 'attente')
            ->update(['statut' => 'en_cours', 'debut_le' => now(), 'updated_at' => now()]);
        if ($pris !== 1) {
            return;   // déjà prise par un autre serveur, ou terminée
        }
        try {
            $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
            // recherche restée des heures en attente (tâche planifiée arrêtée) : personne ne l'attend plus, aucun crédit dépensé pour elle
            if (strtotime((string) $ch->created_at) < time() - 7200) {
                Chasse::terminer($this->chasseId, 'delai');

                return;
            }
            $c = Comprehension::completer(Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []), $this->chasseId);
            $p = Planificateur::repartir($c, (int) $ch->budget_serp);
            $plan = $p['plan'];
            // lectures gratuites (sites lus directement, ATS, ReliefWeb) : à chaque chasse, sans toucher au budget payant
            $lectures = TacheLectures::aFaire($c);
            DB::table('chasses')->where('id', $this->chasseId)->update([
                'contexte' => json_encode($c->versTableau(), JSON_UNESCAPED_UNICODE),
                'plan' => json_encode(['requetes' => array_map('count', $plan), 'exploration' => $p['exploration'], 'lectures' => $lectures]),
                'taches_restantes' => count($plan) + ($lectures ? 1 : 0), 'updated_at' => now(),
            ]);
            // éclaireur (§ 8.2) : tâche à part, la chasse ne l'attend pas ; passage noté tout de suite (un seul serveur le lance)
            if (\App\Services\Opportunites\Eclaireur\Eclaireur::doitTourner($c)) {
                \App\Services\Opportunites\Eclaireur\Eclaireur::noterPassage($c);
                TacheEclaireur::dispatch($this->chasseId)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
            }
            if ($plan === [] && ! $lectures) {
                Chasse::terminer($this->chasseId, 'rien_a_faire');

                return;
            }
            foreach ($plan as $chercheur => $formules) {
                Chasse::canal($this->chasseId, (string) $chercheur, false);
                TacheChercheur::dispatch($this->chasseId, (string) $chercheur, $formules)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
            }
            // après les recherches rapides : les premières offres arrivent en quelques secondes (D-086)
            if ($lectures) {
                Chasse::canal($this->chasseId, TacheLectures::CLE, false);
                TacheLectures::dispatch($this->chasseId)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
            }
        } catch (\Throwable $e) {
            Log::error('Détecteur : chasse #' . $this->chasseId . ' en erreur : ' . $e->getMessage());
            DB::table('chasses')->where('id', $this->chasseId)->update(['statut' => 'erreur', 'motif_fin' => 'erreur', 'fin_le' => now()]);
        }
    }
}
