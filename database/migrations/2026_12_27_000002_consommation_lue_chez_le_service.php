<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Page Administration › API : derniers chiffres donnés par le service lui-même (quota réel, déjà utilisé, date de remise à zéro), D-095. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('api_keys') && ! Schema::hasColumn('api_keys', 'service_infos')) {
            Schema::table('api_keys', function (Blueprint $t) {
                $t->text('service_infos')->nullable();
            });
        }
    }

    public function down(): void {}
};
