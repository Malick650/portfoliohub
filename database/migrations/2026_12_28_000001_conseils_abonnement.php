<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fenêtre « prenez plutôt un plan » avant un paiement à l'unité (D-098) : une ligne par personne, document et jour. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conseils_abonnement')) {
            Schema::create('conseils_abonnement', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('type', 10);
                $t->unsignedBigInteger('item_id');
                $t->date('jour')->index();
                $t->unsignedBigInteger('plan_id');
                $t->string('choix', 10)->nullable();
                $t->dateTime('choix_le')->nullable();
                $t->unique(['user_id', 'type', 'item_id', 'jour'], 'conseil_unique');
            });
        }
    }

    public function down(): void {}
};
