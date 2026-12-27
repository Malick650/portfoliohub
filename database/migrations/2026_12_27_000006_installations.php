<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Appareils où l'application est vraiment installée : signalés par le navigateur, jamais par un clic (D-096). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('installations')) {
            Schema::create('installations', function (Blueprint $t) {
                $t->id();
                $t->char('appareil', 36)->unique();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('systeme', 20);
                $t->string('navigateur', 20);
                $t->dateTime('installee_le');
                $t->dateTime('ouverte_le')->nullable()->index();
                $t->unsignedInteger('ouvertures')->default(0);
                $t->dateTime('retiree_le')->nullable();
            });
        }
    }

    public function down(): void {}
};
