<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trace des activités suspectes et des actions sensibles (D-067). Écrit par App\Services\JournalSecurite, conservé 90 jours. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('journal_securite')) {
            return;
        }
        Schema::create('journal_securite', function (Blueprint $t) {
            $t->id();
            $t->string('type', 40);
            $t->unsignedTinyInteger('gravite')->default(1);   // 1 information, 2 suspect, 3 grave
            $t->unsignedInteger('nb')->default(1);            // même événement répété dans la minute
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('methode', 8)->nullable();
            $t->string('chemin', 255)->nullable();
            $t->string('navigateur', 255)->nullable();
            $t->string('detail', 500)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->index(['created_at', 'gravite']);
            $t->index(['ip', 'created_at']);
            $t->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_securite');
    }
};
