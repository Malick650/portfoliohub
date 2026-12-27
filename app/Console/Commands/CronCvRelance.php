<?php

namespace App\Console\Commands;

use App\Services\Relances;
use Illuminate\Console\Command;

class CronCvRelance extends Command
{
    protected $signature = 'ph:cron-cv-relance';
    protected $description = "Relance e-mail des utilisateurs ayant un CV non publié";

    public function handle(): int
    {
        $r = Relances::envoyer('cv');
        $this->info($r['envoyes'] . ' e-mail(s) envoyé(s), ' . $r['erreurs'] . ' erreur(s).');

        return self::SUCCESS;
    }
}
