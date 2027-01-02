<?php

namespace App\Console\Commands;

use App\Services\RelancesAbonnement;
use Illuminate\Console\Command;

class AbonnementsRelance extends Command
{
    protected $signature = 'ph:abonnements-relance';

    protected $description = 'E-mails de fin d’abonnement, de paiement abandonné et de proposition de formule';

    public function handle(): int
    {
        $r = RelancesAbonnement::envoyer();
        $this->info("{$r['fin']} fin(s), {$r['abandon']} paiement(s) abandonné(s), {$r['offre']} proposition(s), {$r['erreurs']} erreur(s).");

        return self::SUCCESS;
    }
}
