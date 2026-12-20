<?php

namespace App\Console\Commands;

use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

/**
 * D-059 — Relance planifiée recommandée par Moneroo : re-vérifie auprès de Moneroo les paiements restés en attente
 * (client parti avant le retour, webhook perdu), par le même chemin sécurisé que le webhook (contrôles, activation unique).
 */
class PaiementsRelance extends Command
{
    protected $signature = 'ph:paiements-relance {--heures=48 : ancienneté maximale des paiements en attente} {--max=50 : nombre maximal par table}';

    protected $description = 'Re-vérifie auprès de Moneroo les paiements restés en attente';

    public function handle(PaymentService $payments): int
    {
        $b = $payments->relancerEnAttente((int) $this->option('heures'), (int) $this->option('max'));
        $this->info(sprintf('%d vérifié(s), %d réussi(s), %d échoué(s), %d erreur(s).', $b['verifies'], $b['reussis'], $b['echoues'], $b['erreurs']));

        return self::SUCCESS;
    }
}
