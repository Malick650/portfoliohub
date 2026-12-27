<?php

namespace App\Services;

use Database\Seeders\EssentialDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Auto-réparation de la base de données.
 *
 *  1. Si la base n'existe plus, tente de la recréer (si le compte MySQL en a le droit).
 *  2. Si une table (ou une colonne) manque, rejoue les migrations idempotentes.
 *  3. Réinsère les données essentielles (admin, abonnements, réglages, moyens de paiement, modèles)
 *     UNIQUEMENT si elles sont absentes — les données existantes ne sont jamais écrasées.
 */
class DatabaseHealer
{
    /** Tables sans lesquelles le site ne peut pas fonctionner. */
    public const CORE_TABLES = [
        'users', 'settings', 'abonnements', 'moyens_paiements', 'templates', 'cv_templates',
        'portfolios', 'cv', 'paiement', 'paiements', 'paiement_cv', 'security_rate_limit',
    ];

    private const PAGE_ATTENTE = '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mise à jour en cours</title></head>'
        . '<body style="margin:0;min-height:100vh;display:grid;place-items:center;font:16px/1.5 system-ui,sans-serif;color:#1f2430;background:#f5f7fb"><main style="max-width:420px;padding:24px;text-align:center">'
        . '<h1 style="font-size:22px;margin:0 0 8px">Mise à jour en cours</h1><p style="margin:0">Le site revient dans quelques secondes. Cette page se recharge toute seule.</p></main></body></html>';

    public function isHealthy(): bool
    {
        try {
            foreach (self::CORE_TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    return false;
                }
            }

            return ! $this->hasPendingMigrations();
        } catch (Throwable) {
            return false;
        }
    }

    /** Migrations pas encore appliquées (ex. colonne ou table ajoutée par cette version) : appliquées automatiquement. */
    public function hasPendingMigrations(): bool
    {
        if (! Schema::hasTable('migrations')) {
            return true;
        }
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')])));
        $ran = $migrator->getRepository()->getRan();

        return count(array_diff($files, $ran)) > 0;
    }

    /** Appelée par le middleware : coût ≈ 0 (résultat mis en cache quelques secondes). */
    public function ensureHealthy(): void
    {
        if (! config('portfoliohub.auto_heal')) {
            return;
        }

        if (Cache::get('ph.db.healthy') === true) {
            return;
        }

        // site tout juste déposé : des milliers de fichiers lus pour la première fois dépassent parfois la limite habituelle de 30 s
        @set_time_limit(180);

        if (! $this->isHealthy()) {
            // Page ouverte dans un navigateur : le travail est découpé et « Mise à jour en cours » se recharge seule, jamais une coupure du serveur
            $r = request();
            $page = ! app()->runningInConsole() && $r->isMethod('GET') && ! $r->ajax() && ! $r->expectsJson();
            if (! $this->heal($page ? 10.0 : 0.0)) {
                throw $this->attente();
            }
            Cache::put('ph.db.healthy', true, config('portfoliohub.heal_check_ttl'));
            if ($page) {
                throw $this->attente();
            }
        }

        Cache::put('ph.db.healthy', true, config('portfoliohub.heal_check_ttl'));

        $this->migrateUploads();
    }

    /** Reprise des fichiers utilisateurs de l'ancien site (par petites passes tant que ce n'est pas terminé). */
    private function migrateUploads(): void
    {
        $uploads = new UploadsMigrator();
        if ($uploads->isDone() || Cache::has('ph.uploads.wait')) {
            return;
        }
        try {
            $r = $uploads->run(8);
            if ($r['source'] === null) {
                Cache::put('ph.uploads.wait', 1, 600); // pas d'ancien dossier trouvé : on réessaiera dans 10 minutes
            }
        } catch (Throwable $e) {
            Log::notice('[uploads] ' . $e->getMessage());
            Cache::put('ph.uploads.wait', 1, 600);
        }
    }

    private function attente(): \Illuminate\Http\Exceptions\HttpResponseException
    {
        return new \Illuminate\Http\Exceptions\HttpResponseException(response(self::PAGE_ATTENTE, 503,
            ['Retry-After' => '5', 'Refresh' => '5', 'Cache-Control' => 'no-store', 'Content-Type' => 'text/html; charset=UTF-8']));
    }

    /** $budget en secondes : au-delà, s'arrête entre deux migrations et rend false (la visite suivante continue). 0 = tout d'un coup. */
    public function heal(float $budget = 0.0): bool
    {
        $debut = microtime(true);
        $lock = Cache::lock('ph.db.heal', 300);

        if (! $lock->get()) {
            // une autre page met déjà la base à jour : attente courte et claire, jamais une erreur
            throw $this->attente();
        }

        // la mise à jour va au bout même si l'hébergeur est lent ou si le visiteur ferme la page
        @set_time_limit(300);
        ignore_user_abort(true);
        try {
            $this->createDatabaseIfMissing();
            DB::purge();
            if ($budget > 0 && Schema::hasTable('migrations')) {
                $m = app('migrator');
                $m->setConnection(config('database.default'));
                $fichiers = array_diff_key($m->getMigrationFiles([database_path('migrations')]), array_flip($m->getRepository()->getRan()));
                foreach ($fichiers as $f) {
                    if (microtime(true) - $debut > $budget) {
                        return false;
                    }
                    Artisan::call('migrate', ['--force' => true, '--path' => $f, '--realpath' => true]);
                }
            }
            Artisan::call('migrate', ['--force' => true]);
            (new EssentialDataSeeder())->run();
            Cache::forget('ph-structure');   // structure relue après les migrations (D-083)
            Cache::forever('ph-structure:n', bin2hex(random_bytes(6)));
            Log::warning('[auto-heal] Schéma et données essentielles vérifiés / restaurés.');

            return true;
        } catch (Throwable $e) {
            Log::critical('[auto-heal] Échec de la réparation : ' . $e->getMessage());
            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function createDatabaseIfMissing(): void
    {
        $default = config('database.default');
        $conn = config("database.connections.$default");

        if (! in_array($conn['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            return;
        }

        try {
            DB::connection()->getPdo();

            return; // la base existe
        } catch (Throwable) {
            // la base est absente : on se connecte sans nom de base
        }

        $db = $conn['database'];
        if (! preg_match('/^[A-Za-z0-9_\-]+$/', (string) $db)) {
            throw new \RuntimeException('Nom de base invalide.');
        }

        config(["database.connections.ph_bootstrap" => array_merge($conn, ['database' => null])]);
        DB::connection('ph_bootstrap')->statement(
            "CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
        );
        DB::purge('ph_bootstrap');
        DB::purge($default);
    }
}
