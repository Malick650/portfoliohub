<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-051 — « Mes portfolios » comme « Mes CV » : portfolios.doc_name = nom du portfolio dans la liste (« Renommer »),
 * distinct du prénom/nom affichés sur le site. Idempotente, aucune donnée touchée ; down() volontairement vide.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('portfolios') && ! Schema::hasColumn('portfolios', 'doc_name')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('doc_name', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
