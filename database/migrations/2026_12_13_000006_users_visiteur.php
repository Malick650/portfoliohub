<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comptes visiteurs (D-040, 13/12/2026) : on peut créer un CV, un portfolio ou une lettre, et consulter les offres, sans s'inscrire.
 * Un compte temporaire « visiteur » (users.is_guest = 1) porte ce travail ; il devient le vrai compte à l'inscription, ou son travail
 * est transféré au compte existant à la connexion (App\Support\Visiteur). Migration idempotente (D-005).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'is_guest')) {
            Schema::table('users', function (Blueprint $t) {
                $t->tinyInteger('is_guest')->default(0);
                $t->index('is_guest', 'idx_users_is_guest');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_guest')) {
            Schema::table('users', function (Blueprint $t) {
                $t->dropIndex('idx_users_is_guest');
                $t->dropColumn('is_guest');
            });
        }
    }
};
