<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `broadcasts` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('broadcasts')) {
            Schema::create('broadcasts', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('title', 177);
            $table->text('message');
            $table->string('image_path', 177)->nullable();
            $table->integer('created_by');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index(['created_by'], 'idx_created_by');
            $table->index(['created_at'], 'idx_created_at');
            });

            return;
        }

        if (! Schema::hasColumn('broadcasts', 'title')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->string('title', 177);
            });
        }

        if (! Schema::hasColumn('broadcasts', 'message')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->text('message');
            });
        }

        if (! Schema::hasColumn('broadcasts', 'image_path')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->string('image_path', 177)->nullable();
            });
        }

        if (! Schema::hasColumn('broadcasts', 'created_by')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->integer('created_by');
            });
        }

        if (! Schema::hasColumn('broadcasts', 'created_at')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('broadcasts', 'updated_at')) {
            Schema::table('broadcasts', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
