<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('consentements_alerte')) {
            return;
        }
        Schema::create('consentements_alerte', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->primary();
            $t->timestamp('accepte_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentements_alerte');
    }
};
