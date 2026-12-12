<?php

namespace App\Console\Commands;

use App\Support\Legacy\Runtime;
use Illuminate\Console\Command;

class CronPortfolioRelance extends Command
{
    protected $signature = 'ph:cron-portfolio-relance';
    protected $description = "Relance e-mail des utilisateurs ayant un portfolio non publié";

    public function handle(): int
    {
        Runtime::cli('cron_portfolio_relance');

        return self::SUCCESS;
    }
}
