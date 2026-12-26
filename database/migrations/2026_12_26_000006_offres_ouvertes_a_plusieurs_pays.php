<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Offre à distance ouverte à plusieurs pays (D-086) : « * » (monde entier) ou « ,BJ,TG,SN, ». Vide pour une offre d'un seul pays. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_offers') && ! Schema::hasColumn('job_offers', 'pays_ouverts')) {
            Schema::table('job_offers', fn (Blueprint $t) => $t->string('pays_ouverts', 900)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('job_offers', 'pays_ouverts')) {
            Schema::table('job_offers', fn (Blueprint $t) => $t->dropColumn('pays_ouverts'));
        }
    }
};
