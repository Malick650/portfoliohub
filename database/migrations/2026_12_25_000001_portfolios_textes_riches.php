<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('portfolios', 'textes_riches')) {
            Schema::table('portfolios', function (Blueprint $t) {
                $t->longText('textes_riches')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('portfolios', 'textes_riches')) {
            Schema::table('portfolios', fn (Blueprint $t) => $t->dropColumn('textes_riches'));
        }
    }
};
