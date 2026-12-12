<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support — pièces jointes dans la conversation.
 *
 *  - support_messages.attachments : liste JSON des fichiers d'un message (NULL = message texte seul), par exemple
 *      [{"n":"capture.png","s":48213,"t":"image/png","k":"a1b2…c3.png","i":1}]
 *      n = nom d'origine nettoyé · s = taille (octets) · t = type MIME détecté · k = nom du fichier sur le disque · i = 1 si image.
 *    Les fichiers eux-mêmes vivent dans storage/app/private/support/<id utilisateur>/ (JAMAIS dans public/) et ne sont servis que
 *    par des routes authentifiées (voir App\Support\Chat\SupportAttachments et docs/SUPPORT_PAGE.md).
 *
 * Idempotente (aucune donnée existante n'est touchée) ; down() volontairement vide, comme les autres migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_messages') || Schema::hasColumn('support_messages', 'attachments')) {
            return;
        }

        Schema::table('support_messages', function (Blueprint $table) {
            $table->text('attachments')->nullable();
        });
    }

    public function down(): void
    {
    }
};
