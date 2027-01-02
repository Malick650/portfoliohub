<?php

namespace App\Console\Commands;

use App\Services\DoubleAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Dépannage depuis le serveur (D-188) : un administrateur a perdu ses appareils, ses codes et sa boîte e-mail. */
class DoubleAdminZero extends Command
{
    protected $signature = 'ph:double-admin {email : adresse de l’administrateur}';

    protected $description = 'Remet à zéro la deuxième vérification d’un administrateur';

    public function handle(): int
    {
        $id = (int) DB::table('users')->where('email', mb_strtolower((string) $this->argument('email')))->where('role', 0)->value('id');
        if ($id === 0) {
            $this->error('Aucun administrateur avec cette adresse.');

            return self::FAILURE;
        }
        $this->info(DoubleAdmin::remettreAZero($id) . ' moyen(s) retiré(s). Le mot de passe suffit jusqu’à la prochaine activation.');

        return self::SUCCESS;
    }
}
