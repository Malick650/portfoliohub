<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moteur d'offres, étape 2 : synonymes donnés par l'IA (gardés pour tout le monde, par pays) et rubrique d'offres de chaque site.
 * Additive et idempotente (D-005 / D-006) : rien n'est supprimé ni modifié.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_synonyms')) {
            Schema::create('job_synonyms', function (Blueprint $t) {
                $t->id();
                $t->string('q_norm', 160);
                $t->char('pays', 2);
                $t->text('terms');
                $t->timestamp('created_at')->nullable();
                $t->unique(['q_norm', 'pays'], 'uq_job_synonym');
            });
        }
        if (Schema::hasTable('job_sites') && ! Schema::hasColumn('job_sites', 'jobs_path')) {
            Schema::table('job_sites', function (Blueprint $t) {
                $t->string('jobs_path', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        // additive : rien à défaire automatiquement
    }
};