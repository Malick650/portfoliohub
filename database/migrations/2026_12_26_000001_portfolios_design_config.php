<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personnalisation visuelle d'un portfolio (D-065) : JSON des seuls écarts par rapport au modèle.
 * NULL = le portfolio s'affiche sans aucun réglage. Contrat : App\Support\Portfolio\PortfolioDesign.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('portfolios') && ! Schema::hasColumn('portfolios', 'design_config')) {
            Schema::table('portfolios', function (Blueprint $t) {
                $t->longText('design_config')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('portfolios', 'design_config')) {
            Schema::table('portfolios', fn (Blueprint $t) => $t->dropColumn('design_config'));
        }
    }
};
