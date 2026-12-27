<?php

namespace App\Console\Commands;

use App\Services\Relances;
use Illuminate\Console\Command;

class CronPortfolioRelance extends Command
{
    protected $signature = 'ph:cron-portfolio-relance';
    protected $description = "Relance e-mail des utilisateurs ayant un portfolio non publié";

    public function handle(): int
    {
        $r = Relances::envoyer('portfolio');
        $this->info($r['envoyes'] . ' e-mail(s) envoyé(s), ' . $r['erreurs'] . ' erreur(s).');

        return self::SUCCESS;
    }
}
