<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Super administrateur écrit noir sur blanc (D-108). Avant : « aucune ligne de droits » voulait dire « tous les droits ».
 * Les administrateurs sans aucune ligne le jour de la mise à jour gardent leurs droits ; ensuite, aucune ligne = aucun accès.
 * Relancée, elle ne change rien (la colonne existe déjà).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::hasColumn('users', 'super_admin')) {
            return;
        }
        Schema::table('users', fn (Blueprint $t) => $t->boolean('super_admin')->default(false));
        if (Schema::hasColumn('users', 'role') && Schema::hasTable('admin_permissions')) {
            DB::table('users')->where('role', 0)->whereNotIn('id', DB::table('admin_permissions')->whereNotNull('admin_id')->select('admin_id'))->update(['super_admin' => 1]);
        }
    }

    public function down(): void {}
};
