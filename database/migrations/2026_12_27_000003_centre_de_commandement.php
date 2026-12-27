<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Centre de commandement de l'administration (D-095) : une ligne par visiteur et par jour, et les adresses que l'administrateur a bloquées. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('visites_site')) {
            Schema::create('visites_site', function (Blueprint $t) {
                $t->id();
                $t->date('jour');
                $t->char('cle', 40);                              // empreinte du visiteur (compte, ou adresse + navigateur)
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('ip', 45)->nullable();
                $t->string('pays', 80)->nullable();
                $t->string('appareil', 12)->default('desktop');   // desktop, mobile, tablet, robot
                $t->string('navigateur', 60)->nullable();
                $t->string('source', 120)->nullable();            // site d'où vient la personne
                $t->string('entree', 190)->nullable();
                $t->string('page', 190)->nullable();
                $t->unsignedInteger('pages')->default(1);
                $t->dateTime('debut');
                $t->dateTime('vu_le')->index();
                $t->unique(['jour', 'cle']);
            });
        }
        if (! Schema::hasTable('adresses_bloquees')) {
            Schema::create('adresses_bloquees', function (Blueprint $t) {
                $t->id();
                $t->string('ip', 45)->unique();
                $t->string('motif', 190)->nullable();
                $t->unsignedBigInteger('admin_id')->nullable();
                $t->dateTime('jusqu_au');
                $t->dateTime('created_at')->nullable();
            });
        }
    }

    public function down(): void {}
};
