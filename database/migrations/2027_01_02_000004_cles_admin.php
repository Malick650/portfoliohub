<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deuxième vérification des administrateurs (D-188) : une ligne par moyen de confirmer son identité
 * (clé d'accès d'un appareil, code de secours, adresse e-mail confirmée). Une table ajoutée, aucune donnée modifiée ; relançable sans effet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cles_admin')) {
            return;
        }
        Schema::create('cles_admin', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('user_id');
            $t->string('type', 10);                          // cle | secours | courriel
            $t->char('empreinte', 64);                       // cle : empreinte de l'identifiant ; secours : empreinte du code ; courriel : empreinte de l'adresse
            $t->text('identifiant')->nullable();             // cle : identifiant public, redonné au navigateur
            $t->text('cle_publique')->nullable();            // cle : clé PUBLIQUE ; la clé privée ne quitte jamais l'appareil
            $t->unsignedBigInteger('compteur')->default(0);
            $t->string('nom', 80)->nullable();
            $t->dateTime('utilise_le')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->unique(['user_id', 'type', 'empreinte'], 'cles_admin_unique');
        });
    }

    public function down(): void
    {
        // Rien : retirer la table enlèverait une protection en service.
    }
};
