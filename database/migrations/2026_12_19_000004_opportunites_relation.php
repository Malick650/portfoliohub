<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités, lot 6 : mise en relation dans les deux sens (spécification § 12).
 *  - alertes_envoyees : une alerte par utilisateur et par offre (§ 12.1), regroupées dans alertes_groupes (1 message toutes les 6 h au plus) ;
 *  - profils_recherche : réglages des alertes (plateforme, e-mail) et visibilité de la fiche anonyme pour les recruteurs ;
 *  - depots_offres et mises_en_relation : offre déposée par un recruteur (§ 12.2), lien privé et demandes de contact (§ 12.4) ;
 *  - whatsapp_etat, whatsapp_expediteurs, whatsapp_messages : offres transférées au WhatsApp de l'administrateur (§ 12.3).
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alertes_groupes')) {
            Schema::create('alertes_groupes', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->integer('nb')->default(0);
                $t->text('offres')->nullable();   // JSON : ids des offres
                $t->boolean('lu')->default(false);
                $t->boolean('email_envoye')->default(false);
                $t->dateTime('created_at')->nullable();
                $t->index(['user_id', 'created_at'], 'idx_agr_user');
            });
        }
        if (! Schema::hasTable('alertes_envoyees')) {
            Schema::create('alertes_envoyees', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->integer('offre_id');
                $t->tinyInteger('note')->default(0);
                $t->integer('groupe_id')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['user_id', 'offre_id'], 'uq_alerte');
                $t->index(['user_id', 'groupe_id'], 'idx_alerte_groupe');
            });
        }
        if (Schema::hasTable('profils_recherche')) {
            $cols = [
                'alertes_actives' => fn (Blueprint $t) => $t->boolean('alertes_actives')->default(true),
                'alertes_email' => fn (Blueprint $t) => $t->boolean('alertes_email')->default(false),
                'visible_recruteurs' => fn (Blueprint $t) => $t->boolean('visible_recruteurs')->default(true),
            ];
            foreach ($cols as $col => $def) {
                if (! Schema::hasColumn('profils_recherche', $col)) {
                    Schema::table('profils_recherche', function (Blueprint $t) use ($def) {
                        $def($t);
                    });
                }
            }
        }
        if (! Schema::hasTable('depots_offres')) {
            Schema::create('depots_offres', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('offre_id')->nullable();
                $t->char('jeton_hash', 64)->unique('uq_depot_jeton');
                $t->string('contact_nom', 120)->nullable();
                $t->string('contact_email', 190)->nullable();
                $t->string('contact_tel', 40)->nullable();
                $t->char('ip_hash', 64)->nullable();
                $t->string('statut', 16)->default('publie');   // publie, a_verifier, rejete
                $t->dateTime('expire_le')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }
        if (! Schema::hasTable('mises_en_relation')) {
            Schema::create('mises_en_relation', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('depot_id');
                $t->integer('user_id');
                $t->string('statut', 12)->default('demandee');   // demandee, acceptee, refusee
                $t->dateTime('created_at')->nullable();
                $t->dateTime('repondu_le')->nullable();
                $t->unique(['depot_id', 'user_id'], 'uq_relation');
                $t->index(['user_id', 'statut'], 'idx_relation_user');
            });
        }
        if (! Schema::hasTable('whatsapp_etat')) {
            Schema::create('whatsapp_etat', function (Blueprint $t) {
                $t->increments('id');
                $t->string('passerelle', 8)->default('qr');   // qr, cloud
                $t->string('etat', 16)->default('deconnecte');   // deconnecte, qr, connecte, reconnexion, bloque, erreur
                $t->string('numero_masque', 40)->nullable();
                $t->text('qr_courant')->nullable();
                $t->dateTime('qr_expire_le')->nullable();
                $t->dateTime('lie_le')->nullable();
                $t->dateTime('dernier_battement')->nullable();
                $t->dateTime('dernier_message_le')->nullable();
                $t->string('erreur', 255)->nullable();
            });
        }
        if (! Schema::hasTable('whatsapp_expediteurs')) {
            Schema::create('whatsapp_expediteurs', function (Blueprint $t) {
                $t->increments('id');
                $t->char('numero_hash', 64)->unique('uq_wa_exp');
                $t->string('numero_masque', 40);
                $t->string('libelle', 80)->nullable();
                $t->boolean('actif')->default(true);
                $t->dateTime('created_at')->nullable();
            });
        }
        if (! Schema::hasTable('whatsapp_messages')) {
            Schema::create('whatsapp_messages', function (Blueprint $t) {
                $t->increments('id');
                $t->string('wa_id', 128)->unique('uq_wa_msg');
                $t->char('expediteur_hash', 64)->nullable();
                $t->string('type', 12)->default('texte');   // texte, image, document
                $t->mediumText('texte')->nullable();
                $t->string('media_chemin', 255)->nullable();
                $t->string('media_mime', 60)->nullable();
                $t->string('statut', 10)->default('recu');   // recu, traite, ignore, erreur
                $t->string('motif', 160)->nullable();
                $t->integer('offres_creees')->default(0);
                $t->integer('offres_fusionnees')->default(0);
                $t->integer('offres_a_verifier')->default(0);
                $t->tinyInteger('essais')->default(0);
                $t->dateTime('recu_le')->nullable();
                $t->dateTime('traite_le')->nullable();
                $t->index(['statut', 'recu_le'], 'idx_wa_statut');
            });
        }
    }

    public function down(): void
    {
        // additive : rien n'est supprimé (D-005)
    }
};
