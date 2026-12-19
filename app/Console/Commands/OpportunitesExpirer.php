<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Opportunites\Apprentissage\Apprentissage;
use App\Services\Opportunites\Noyau\CacheRequetes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entretien quotidien du détecteur (§ 13.3), sans aucun appel externe (R1, test d'acceptation 8) :
 * offres dont la date limite est passée → expirées ; cache des réponses et verrous périmés purgés ; oubli de l'apprentissage.
 */
final class OpportunitesExpirer extends Command
{
    protected $signature = 'opportunites:expirer';

    protected $description = "Détecteur d'opportunités : expiration des offres, purge des caches, oubli (aucun appel externe)";

    public function handle(): int
    {
        $exp = DB::table('job_offers')->where('statut', 'actif')->whereNotNull('date_limite')->where('date_limite', '<', date('Y-m-d'))
            ->update(['statut' => 'expire', 'updated_at' => now()]);
        // sans date limite : expirée quand elle n'est plus d'actualité (publiée il y a plus de « duree_vie_offre_jours » jours)
        $exp += DB::table('job_offers')->where('statut', 'actif')->whereNull('date_limite')
            ->whereRaw('COALESCE(date_publication, DATE(created_at)) < ?', [\App\Services\Jobs\JobSearchEngine::limiteActualite()])
            ->update(['statut' => 'expire', 'updated_at' => now()]);
        $cache = Schema::hasTable('cache_requetes') ? CacheRequetes::purger() : 0;
        if (Schema::hasTable('opportunites_verrous')) {
            DB::table('opportunites_verrous')->where('expire_le', '<', now())->delete();
        }
        if (Schema::hasTable('formules')) {
            Apprentissage::oublier();
        }
        $this->info("Offres expirées : $exp ; réponses purgées : $cache.");

        return self::SUCCESS;
    }
}
