<?php

use App\Services\Opportunites\Relation\AnalyseAnnonce;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 1. Emplois rangés parmi les bourses, remis à leur place. 2. Offres saisies par l'administrateur sans pays (D-089) : elles n'apparaissaient dans aucune recherche. Aucun texte modifié, aucune alerte. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_offers') || ! Schema::hasColumn('job_offers', 'pays') || ! Schema::hasColumn('job_offers', 'created_by')) {
            return;
        }
        // « Appel à candidatures pour le recrutement d'un conducteur » rangé parmi les bourses : c'est un emploi
        if (Schema::hasColumn('job_offers', 'categorie')) {
            $emplois = DB::table('job_offers')->where('categorie', 'bourse')->get(['id', 'titre'])
                ->filter(fn ($o) => \App\Services\Opportunites\Services\Bourse\Bourse::estUnEmploi((string) $o->titre))->pluck('id')->all();
            foreach (array_chunk($emplois, 500) as $lot) {
                DB::table('job_offers')->whereIn('id', $lot)->update(['categorie' => 'emploi']);
            }
        }
        foreach (DB::table('job_offers')->whereNotNull('created_by')->where(fn ($w) => $w->whereNull('pays')->orWhere('pays', ''))->limit(500)->pluck('id') as $id) {
            try {
                AnalyseAnnonce::ranger((int) $id, [], false);
            } catch (\Throwable $e) {
                report($e);   // une offre illisible n'arrête pas la mise à jour
            }
        }
    }

    public function down(): void
    {
    }
};
