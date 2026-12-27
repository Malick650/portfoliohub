<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Numéros de retrait enregistrés par les administrateurs, scellés (D-095). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('retrait_numeros')) {
            Schema::create('retrait_numeros', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('admin_id');
                $t->char('empreinte', 64);
                $t->text('scelle');
                $t->dateTime('utilise_le')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['admin_id', 'empreinte']);
            });
        }
    }

    public function down(): void {}
};
