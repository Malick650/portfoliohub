<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v49 : personnalisation des sections d'un CV (titres + ordre), colonne JSON cv.section_config. Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cv') && ! Schema::hasColumn('cv', 'section_config')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('section_config')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
