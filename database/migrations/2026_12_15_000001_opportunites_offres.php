<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités (spécification § 4.2, migration 000001) : colonnes du pipeline sur job_offers.
 *  service (emploi | stage | bourse), canal (google_jobs, facebook, linkedin, sites_web…), contacts lus dans le texte,
 *  lien d'origine nettoyé, note 0-100 et son détail, score anti-arnaque, empreinte de contenu (dédoublonnage entre canaux),
 *  champs propres au service, dernière fois vue, ULID exposé au navigateur (jamais l'id numérique).
 * Idempotente et additive : aucune donnée existante n'est modifiée ni supprimée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_offers')) {
            return;
        }
        $cols = [
            'service' => fn (Blueprint $t) => $t->string('service', 10)->nullable(),
            'canal' => fn (Blueprint $t) => $t->string('canal', 20)->nullable(),
            'ville' => fn (Blueprint $t) => $t->string('ville', 120)->nullable(),
            'contact_email' => fn (Blueprint $t) => $t->string('contact_email', 190)->nullable(),
            'contact_tel' => fn (Blueprint $t) => $t->string('contact_tel', 40)->nullable(),
            'contact_whatsapp' => fn (Blueprint $t) => $t->string('contact_whatsapp', 40)->nullable(),
            'lien_origine' => fn (Blueprint $t) => $t->string('lien_origine', 600)->nullable(),
            'note' => fn (Blueprint $t) => $t->tinyInteger('note')->nullable(),
            'note_details' => fn (Blueprint $t) => $t->text('note_details')->nullable(),
            'fiabilite_arnaque' => fn (Blueprint $t) => $t->tinyInteger('fiabilite_arnaque')->nullable(),
            'empreinte_contenu' => fn (Blueprint $t) => $t->char('empreinte_contenu', 40)->nullable(),
            'champs_service' => fn (Blueprint $t) => $t->text('champs_service')->nullable(),
            'vue_le' => fn (Blueprint $t) => $t->dateTime('vue_le')->nullable(),
            'ulid' => fn (Blueprint $t) => $t->char('ulid', 26)->nullable(),
        ];
        foreach ($cols as $col => $def) {
            if (! Schema::hasColumn('job_offers', $col)) {
                Schema::table('job_offers', function (Blueprint $t) use ($def) {
                    $def($t);
                });
            }
        }
        $idx = [
            'idx_off_pays_service' => ['pays', 'service', 'statut', 'created_at'],
            'idx_off_contenu' => ['empreinte_contenu', 'created_at'],
            'uq_off_ulid' => ['ulid'],
        ];
        foreach ($idx as $name => $on) {
            if (! Schema::hasIndex('job_offers', $name)) {
                Schema::table('job_offers', function (Blueprint $t) use ($name, $on) {
                    str_starts_with($name, 'uq_') ? $t->unique($on, $name) : $t->index($on, $name);
                });
            }
        }
        // Recherche plein texte (MariaDB / MySQL seulement) ; sans elle, la recherche locale reste en LIKE sur le titre.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && ! Schema::hasIndex('job_offers', 'ft_offre')) {
            try {
                DB::statement('ALTER TABLE job_offers ADD FULLTEXT ft_offre (titre, description)');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Index FULLTEXT ft_offre non créé : ' . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
    }
};
