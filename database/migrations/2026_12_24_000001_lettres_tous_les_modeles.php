<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tous les modèles de lettre redeviennent actifs : l'ancien réglage (liste restreinte) est retiré.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('setting_key', 'lettre_templates_actifs')->delete();
    }

    public function down(): void {}
};
