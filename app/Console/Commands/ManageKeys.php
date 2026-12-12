<?php

namespace App\Console\Commands;

use App\Services\KeyManager;
use Illuminate\Console\Command;

class ManageKeys extends Command
{
    protected $signature = 'ph:keys
        {--migrate : Convertir les clés de paiement de l\'ancien format (enc:v1:) au format Laravel (nécessite LEGACY_APP_SECRET)}
        {--apply : Écrire MONEROO_LIVE_KEY / MONEROO_SANDBOX_KEY du .env dans la base (clés vides ou illisibles seulement)}
        {--force : Avec --apply : remplace aussi les clés déjà lisibles}';

    protected $description = 'Affiche l\'état des clés (paiement, Google, Facebook, SMTP, IA) et les insère / convertit en base.';

    public function handle(KeyManager $keys): int
    {
        if ($this->option('migrate')) {
            $r = $keys->migrateLegacy();
            $this->info("Clés converties : {$r['converted']} — illisibles (ancien APP_SECRET absent/faux) : {$r['unreadable']}");
        }

        if ($this->option('apply')) {
            $r = $keys->applyEnvKeys((bool) $this->option('force'));
            $this->info('Moneroo (.env → base) : ' . $r['action'] . ($r['live'] ? ' [live]' : '') . ($r['sandbox'] ? ' [sandbox]' : ''));
        }

        $this->newLine();
        $this->line('<options=bold>Clés stockées en base (moyens_paiements)</>');
        $rows = $keys->paymentRows();
        $rows ? $this->table(['id', 'nom', 'mode', 'actif', 'clé live', 'clé sandbox'],
            array_map(fn ($r) => [$r['id'], $r['nom'], $r['mode'], $r['active'], $r['live'], $r['sandbox']], $rows))
            : $this->warn('Aucun moyen de paiement en base : renseignez MONEROO_LIVE_KEY dans .env puis lancez « php artisan ph:keys --apply ».');

        $this->line('<options=bold>Autres clés (.env ou ancien secrets.local.php)</>');
        $this->table(['clé', 'état'], collect($keys->externalKeys())->map(fn ($v, $k) => [$k, $v])->values()->all());

        return self::SUCCESS;
    }
}
