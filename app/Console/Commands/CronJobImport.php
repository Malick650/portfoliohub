<?php

namespace App\Console\Commands;

use App\Support\Legacy\Runtime;
use Illuminate\Console\Command;

class CronJobImport extends Command
{
    protected $signature = 'ph:cron-job-import';
    protected $description = "Import automatique des offres d'emploi (flux RSS/Atom) et expiration";

    public function handle(): int
    {
        Runtime::cli('cron_job_import');

        return self::SUCCESS;
    }
}
