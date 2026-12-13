<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IA « Gratuit / Optimisé » (Administration › API › OpenRouter) :
 *  - api_keys.mode : 'free' (modèle gratuit openrouter/free pour tout) ou 'optimized' (modèle payant adapté à chaque service) ;
 *  - site_config   : modèle imposé par l'administrateur pour un service (valeurs chiffrées, SecretVault).
 * Idempotent, additif : aucune donnée modifiée ni supprimée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('api_keys') && ! Schema::hasColumn('api_keys', 'mode')) {
            Schema::table('api_keys', function (Blueprint $table) {
                $table->string('mode', 12)->default('free');
            });
        }
        if (! Schema::hasTable('site_config')) {
            Schema::create('site_config', function (Blueprint $table) {
                $table->string('name', 80)->primary();
                $table->text('value_enc')->nullable();
                $table->boolean('is_secret')->default(false);
                $table->dateTime('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
