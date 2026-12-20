<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-059 — Ce que Moneroo a réellement encaissé, enregistré à chaque vérification serveur (retour du client, webhook, relance) :
 * montant payé frais compris, frais, montant reçu, devise et taux, moyen réel (MTN, Moov, carte…), passerelle,
 * numéro masqué, identifiants, statut et dates Moneroo ; page d'origine du client (retour_url) et lien de paiement Moneroo
 * conservé pour pouvoir REPRENDRE le même paiement (checkout_url, déjà présent sur paiement / paiement_cv). Mêmes colonnes sur les trois tables de paiement
 * (paiements = abonnements, paiement = portfolios, paiement_cv = CV).
 * Idempotente, colonnes toutes nullables, aucune donnée existante modifiée ; down() volontairement vide (D-005).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['paiements', 'paiement', 'paiement_cv'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $cols = [
                'montant_paye' => fn (Blueprint $t) => $t->decimal('montant_paye', 14, 2)->nullable(),
                'devise_payee' => fn (Blueprint $t) => $t->string('devise_payee', 10)->nullable(),
                'frais' => fn (Blueprint $t) => $t->decimal('frais', 14, 2)->nullable(),
                'montant_recu' => fn (Blueprint $t) => $t->decimal('montant_recu', 14, 2)->nullable(),
                'devise_recue' => fn (Blueprint $t) => $t->string('devise_recue', 10)->nullable(),
                'taux_change' => fn (Blueprint $t) => $t->decimal('taux_change', 14, 6)->nullable(),
                'moyen_code' => fn (Blueprint $t) => $t->string('moyen_code', 60)->nullable(),
                'moyen_libelle' => fn (Blueprint $t) => $t->string('moyen_libelle', 120)->nullable(),
                'moyen_type' => fn (Blueprint $t) => $t->string('moyen_type', 20)->nullable(),
                'payeur_masque' => fn (Blueprint $t) => $t->string('payeur_masque', 40)->nullable(),
                'passerelle' => fn (Blueprint $t) => $t->string('passerelle', 120)->nullable(),
                'passerelle_ref' => fn (Blueprint $t) => $t->string('passerelle_ref', 191)->nullable(),
                'moneroo_id' => fn (Blueprint $t) => $t->string('moneroo_id', 191)->nullable(),
                'moneroo_statut' => fn (Blueprint $t) => $t->string('moneroo_statut', 20)->nullable(),
                'moneroo_env' => fn (Blueprint $t) => $t->string('moneroo_env', 20)->nullable(),
                'motif_echec' => fn (Blueprint $t) => $t->string('motif_echec', 255)->nullable(),
                'initie_le' => fn (Blueprint $t) => $t->dateTime('initie_le')->nullable(),
                'paye_le' => fn (Blueprint $t) => $t->dateTime('paye_le')->nullable(),
                'verifie_le' => fn (Blueprint $t) => $t->dateTime('verifie_le')->nullable(),
                'retour_url' => fn (Blueprint $t) => $t->string('retour_url', 500)->nullable(),
                'checkout_url' => fn (Blueprint $t) => $t->string('checkout_url', 1000)->nullable(),
            ];
            foreach ($cols as $name => $add) {
                if (! Schema::hasColumn($table, $name)) {
                    Schema::table($table, function (Blueprint $t) use ($add) {
                        $add($t);
                    });
                }
            }
        }
    }

    public function down(): void
    {
    }
};
