<?php

namespace App\Console\Commands;

use App\Services\RelancesAbonnement;
use Illuminate\Console\Command;

/** D-145 : donne une date de fin aux comptes qui ont un plan payant sans l'avoir payé. Sans --appliquer : compte seulement. */
class FinComptesNonPayes extends Command
{
    protected $signature = 'ph:fin-non-payes {--jours=30} {--max=100} {--appliquer}';

    protected $description = 'Date de fin et e-mail pour les comptes qui ont un plan payant jamais payé';

    public function handle(): int
    {
        $r = RelancesAbonnement::finNonPayes(max(7, (int) $this->option('jours')), max(1, (int) $this->option('max')), (bool) $this->option('appliquer'));
        $this->info("{$r['concernes']} compte(s), {$r['dates']} date(s) posée(s), {$r['envoyes']} e-mail(s), {$r['erreurs']} erreur(s).");

        return self::SUCCESS;
    }
}
