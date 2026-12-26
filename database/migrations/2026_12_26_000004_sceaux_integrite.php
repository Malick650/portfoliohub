<?php

use App\Services\Payment\IntegritePaiements;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sceaux d'intégrité des paiements et des formules (D-075). Idempotente (D-005).
 * Les lignes existantes ne sont scellées qu'au moment où la colonne est créée : relancer la migration ne rescelle jamais une ligne modifiée ensuite.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (IntegritePaiements::TABLES as $kind => $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'sceau')) {
                Schema::table($table, fn (Blueprint $t) => $t->char('sceau', 64)->nullable());
                DB::table($table)->whereIn('statut', ['success', 'succes'])->orderBy('id')
                    ->each(fn ($p) => IntegritePaiements::sceller($kind, (int) $p->id));
            }
        }
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'plan_sceau')) {
            Schema::table('users', fn (Blueprint $t) => $t->char('plan_sceau', 64)->nullable());
            DB::table('users')->orderBy('id')->select('id')->each(fn ($u) => IntegritePaiements::scellerFormule((int) $u->id));
        }
    }

    public function down(): void
    {
        // rien : colonnes additives
    }
};
