<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `portfolio_medias` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portfolio_medias')) {
            Schema::create('portfolio_medias', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('portfolio_id');
            $table->enum('section', ['projet', 'formation', 'experience']);
            $table->unsignedTinyInteger('section_index')->default(0);
            $table->enum('type', ['image', 'video', 'document'])->default('image');
            $table->string('file_path', 500);
            $table->string('file_name', 70)->nullable();
            $table->unsignedInteger('file_size')->nullable()->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['portfolio_id'], 'idx_portfolio_id');
            $table->index(['section', 'section_index'], 'idx_section');
            });

            return;
        }

        if (! Schema::hasColumn('portfolio_medias', 'portfolio_id')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id');
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'section')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->enum('section', ['projet', 'formation', 'experience']);
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'section_index')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->unsignedTinyInteger('section_index')->default(0);
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'type')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->enum('type', ['image', 'video', 'document'])->default('image');
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'file_path')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->string('file_path', 500);
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'file_name')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->string('file_name', 70)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'file_size')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->unsignedInteger('file_size')->nullable()->default(0);
            });
        }

        if (! Schema::hasColumn('portfolio_medias', 'created_at')) {
            Schema::table('portfolio_medias', function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
