<?php

namespace App\Console\Commands;

use App\Services\DatabaseHealer;
use Illuminate\Console\Command;

class HealDatabase extends Command
{
    protected $signature = 'ph:heal {--check : Vérifier seulement, sans rien modifier}';
    protected $description = 'Recrée les tables manquantes et réinsère les données essentielles (admin, plans, clés API…).';

    public function handle(DatabaseHealer $healer): int
    {
        if ($this->option('check')) {
            $ok = $healer->isHealthy();
            $this->line($ok ? 'Base saine.' : 'Tables manquantes : lancez « php artisan ph:heal ».');

            return $ok ? self::SUCCESS : self::FAILURE;
        }

        $healer->heal();
        $this->info('Schéma et données essentielles vérifiés.');

        return self::SUCCESS;
    }
}
