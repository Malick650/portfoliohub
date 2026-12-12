<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page « API » de l'administration : clés OpenRouter, SerpApi… (schéma de la spécification du moteur d'offres, table api_keys).
 * Clé chiffrée (key_enc), 4 derniers caractères en clair (key_hint). Idempotent, additif.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('api_keys')) {
            return;
        }
        Schema::create('api_keys', function (Blueprint $table) {
            $table->increments('id');
            $table->string('provider', 40)->index();
            $table->string('label', 80);
            $table->text('key_enc');
            $table->string('key_hint', 12);
            $table->integer('monthly_quota')->nullable();
            $table->integer('daily_cap')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
    }
};
