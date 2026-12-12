<?php

namespace App\Console\Commands;

use App\Support\Legacy\Runtime;
use Illuminate\Console\Command;

class CronCvRelance extends Command
{
    protected $signature = 'ph:cron-cv-relance';
    protected $description = "Relance e-mail des utilisateurs ayant un CV non publié";

    public function handle(): int
    {
        Runtime::cli('cron_cv_relance');

        return self::SUCCESS;
    }
}
