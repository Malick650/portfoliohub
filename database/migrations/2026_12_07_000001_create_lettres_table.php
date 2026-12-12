<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lettres de motivation.
 *
 *  - lettres : une ligne par lettre. `content` = JSON (expéditeur, destinataire, objet, corps, signature… voir App\Support\Letter\LetterContent) ;
 *    `design` = JSON (couleur, police : voir LetterTemplates) ; `template` = clé du modèle ; `langue` = langue de la lettre ;
 *    `cv_id` = CV choisi comme point de départ (NULL = page blanche ; si le CV est supprimé la lettre reste valable).
 *  - collaborateurs.item_type accepte maintenant « lettre » (partage d'une lettre, comme pour les CV et les portfolios).
 *
 * Idempotente (rien n'est écrasé) ; down() volontairement vide, comme les autres migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lettres')) {
            Schema::create('lettres', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('cv_id')->nullable();
                $table->string('doc_name', 120)->nullable();
                $table->string('template', 32)->default('classique');
                $table->string('langue', 8)->default('fr');
                $table->longText('content')->nullable();
                $table->text('design')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->index(['user_id', 'updated_at'], 'idx_lettres_user');
            });
        }

        // L'énumération d'origine (cv, portfolio) est élargie ; sur un autre moteur que MySQL/MariaDB (tests), rien à faire.
        if (Schema::hasTable('collaborateurs') && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $col = DB::selectOne("SHOW COLUMNS FROM `collaborateurs` LIKE 'item_type'");
            $type = (string) ($col->Type ?? $col->type ?? '');
            if ($type !== '' && stripos($type, "'lettre'") === false) {
                DB::statement("ALTER TABLE `collaborateurs` MODIFY `item_type` ENUM('cv','portfolio','lettre') NOT NULL");
            }
        }
    }

    public function down(): void
    {
    }
};
